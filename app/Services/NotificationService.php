<?php

namespace App\Services;

use App\Mail\PlatformNotificationMail;
use App\Models\Candidat;
use App\Models\NotificationEmail;
use App\Models\NotificationPreference;
use App\Models\PlatformNotification;
use App\Models\PlatformNotificationDelivery;
use App\Models\PlatformNotificationRecipient;
use App\Models\Role;
use App\Models\User;
use App\Support\Params;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/**
 * Central notification dispatcher.
 *
 * - Persists every notification once (dedupe_key unique constraint).
 * - Delivers independently on in_app / mail / whatsapp channels.
 * - Respects per-administrator preferences (notification_preferences).
 * - Sends e-mails to dynamically managed addresses (notification_emails).
 * - Records every delivery attempt (success or failure) for the history page.
 *
 * All failures are logged and swallowed so business workflows never break.
 */
class NotificationService
{
    public function __construct(
        protected WhatsAppService $whatsApp,
    ) {}

    /** @return array<string, array<string, mixed>> */
    public function events(): array
    {
        return (array) config('notification_events.events', []);
    }

    public function eventDefinition(string $eventKey): ?array
    {
        // Event keys contain dots (e.g. "form.submitted"), so resolve them
        // through the events map instead of dot-notation config lookups.
        $definition = $this->events()[$eventKey] ?? null;

        return is_array($definition) ? $definition : null;
    }

    /**
     * Dispatch a platform notification.
     *
     * Supported payload keys:
     *   title, message, url, icon, level, subject (Model), data (array),
     *   dedupe (string), candidat (Candidat),
     *   candidate_title, candidate_message, candidate_url.
     */
    public function notify(string $eventKey, array $payload): ?PlatformNotification
    {
        try {
            if (! $this->tablesAvailable()) {
                return null;
            }

            $event = $this->eventDefinition($eventKey);
            if (! $event) {
                Log::warning('[Notifications] Événement inconnu.', ['event' => $eventKey]);

                return null;
            }

            $subject = $payload['subject'] ?? null;
            $subjectType = is_object($subject) ? get_class($subject) : null;
            $subjectId = is_object($subject) ? $subject->getKey() : null;
            $dedupeSeed = (string) ($payload['dedupe'] ?? 'default');
            $dedupeKey = $eventKey.'|'.($subjectType ?: 'none').'|'.($subjectId ?? '0').'|'.sha1($dedupeSeed);

            $existing = PlatformNotification::where('dedupe_key', $dedupeKey)->first();
            if ($existing) {
                return $existing;
            }

            $notification = PlatformNotification::create([
                'event_key' => $eventKey,
                'title' => (string) ($payload['title'] ?? ($event['label'] ?? 'Notification')),
                'message' => (string) ($payload['message'] ?? ''),
                'url' => $payload['url'] ?? null,
                'icon' => $payload['icon'] ?? ($event['icon'] ?? null),
                'level' => $payload['level'] ?? ($event['level'] ?? 'info'),
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'data' => $payload['data'] ?? null,
                'dedupe_key' => $dedupeKey,
            ]);

            $sentEmails = [];
            $audience = $event['audience'] ?? 'admins';

            if (in_array($audience, ['admins', 'both'], true)) {
                $this->deliverToAdmins($notification, $event, $eventKey, $sentEmails);
            }

            $this->deliverToConfiguredEmails($notification, $event, $eventKey, $sentEmails);

            $candidat = $payload['candidat'] ?? null;
            if ($candidat instanceof Candidat && in_array($audience, ['candidat', 'both'], true)) {
                $this->deliverToCandidat($notification, $event, $payload, $candidat, $sentEmails);
            }

            return $notification;
        } catch (\Throwable $e) {
            Log::warning('[Notifications] Échec de la génération de la notification.', [
                'event' => $eventKey,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Resolved channel preferences for a given user and event.
     *
     * @return array{in_app: bool, mail: bool, whatsapp: bool}
     */
    public function preferenceFor(User $user, string $eventKey, ?array $defaults = null): array
    {
        $defaults ??= (array) ($this->eventDefinition($eventKey)['defaults'] ?? [
            'in_app' => true,
            'mail' => false,
            'whatsapp' => false,
        ]);

        $row = null;
        try {
            if (Schema::hasTable('notification_preferences')) {
                $row = NotificationPreference::query()
                    ->where('user_id', $user->getKey())
                    ->where('event_key', $eventKey)
                    ->first();
            }
        } catch (\Throwable) {
        }

        if (! $row) {
            return [
                'in_app' => (bool) ($defaults['in_app'] ?? true),
                'mail' => (bool) ($defaults['mail'] ?? false),
                'whatsapp' => (bool) ($defaults['whatsapp'] ?? false),
            ];
        }

        return [
            'in_app' => (bool) $row->in_app,
            'mail' => (bool) $row->mail,
            'whatsapp' => (bool) $row->whatsapp,
        ];
    }

    public function unreadCountForUser(User $user): int
    {
        if (! $this->tablesAvailable()) {
            return 0;
        }

        return PlatformNotificationRecipient::query()
            ->where('recipient_type', 'user')
            ->where('recipient_id', $user->getKey())
            ->whereNull('read_at')
            ->count();
    }

    public function unreadCountForCandidat(int $candidatId): int
    {
        if (! $this->tablesAvailable()) {
            return 0;
        }

        return PlatformNotificationRecipient::query()
            ->where('recipient_type', 'candidat')
            ->where('recipient_id', $candidatId)
            ->whereNull('read_at')
            ->count();
    }

    protected function deliverToAdmins(
        PlatformNotification $notification,
        array $event,
        string $eventKey,
        array &$sentEmails
    ): void {
        $permission = $event['permission'] ?? null;
        $defaults = $event['defaults'] ?? ['in_app' => true, 'mail' => false, 'whatsapp' => false];

        try {
            $users = User::query()->get();
        } catch (\Throwable) {
            return;
        }

        foreach ($users as $user) {
            if (($user->is_active ?? true) === false) {
                continue;
            }

            if ($permission && ! Role::canAccessAction($user, $permission['module'], $permission['action'] ?? 'view')) {
                continue;
            }

            $pref = $this->preferenceFor($user, $eventKey, $defaults);
            $email = trim((string) ($user->email ?? ''));

            if ($pref['in_app']) {
                PlatformNotificationRecipient::firstOrCreate([
                    'platform_notification_id' => $notification->id,
                    'recipient_type' => 'user',
                    'recipient_id' => $user->getKey(),
                ]);
                $this->logDelivery($notification, 'in_app', $email !== '' ? $email : 'user#'.$user->getKey(), 'sent', null, 'user', $user->getKey());
            }

            if ($pref['mail'] && $email !== '') {
                $this->sendMail($notification, $email, 'user', (int) $user->getKey(), $sentEmails);
            }

            if (($pref['whatsapp'] ?? false) && filled($user->phone ?? null)) {
                $this->sendWhatsApp($notification, (string) $user->phone, $notification->message, 'user', (int) $user->getKey());
            }
        }
    }

    protected function deliverToConfiguredEmails(
        PlatformNotification $notification,
        array $event,
        string $eventKey,
        array &$sentEmails
    ): void {
        try {
            $addresses = NotificationEmail::query()->where('is_active', true)->get();
        } catch (\Throwable) {
            return;
        }

        $mailAll = (bool) ($event['mail_all_addresses'] ?? false);
        $legacySubmissionEmail = strtolower(trim(Params::string('notifications.workflow.submission_email', '')));

        foreach ($addresses as $address) {
            $email = trim((string) $address->email);
            if ($email === '') {
                continue;
            }

            // The legacy FormSubmittedNotification already reaches this mailbox.
            if ($eventKey === 'form.submitted' && $legacySubmissionEmail !== '' && strtolower($email) === $legacySubmissionEmail) {
                continue;
            }

            if (! $mailAll && ! $address->receivesEvent($eventKey)) {
                continue;
            }

            $this->sendMail($notification, $email, 'email', null, $sentEmails);
        }
    }

    protected function deliverToCandidat(
        PlatformNotification $notification,
        array $event,
        array $payload,
        Candidat $candidat,
        array &$sentEmails
    ): void {
        $defaults = $event['candidate_defaults'] ?? ['in_app' => true, 'mail' => false, 'whatsapp' => false];

        $title = (string) ($payload['candidate_title'] ?? $payload['title'] ?? $notification->title);
        $message = (string) ($payload['candidate_message'] ?? $payload['message'] ?? $notification->message);
        $url = $payload['candidate_url'] ?? $payload['url'] ?? $notification->url;

        $email = trim((string) ($candidat->email ?? ''));
        $phone = trim((string) ($candidat->phone ?? ''));

        if ($defaults['in_app'] ?? true) {
            $recipient = PlatformNotificationRecipient::firstOrCreate(
                [
                    'platform_notification_id' => $notification->id,
                    'recipient_type' => 'candidat',
                    'recipient_id' => $candidat->getKey(),
                ],
                [
                    'title' => $title,
                    'message' => $message,
                    'url' => $url,
                ]
            );

            if (! $recipient->wasRecentlyCreated) {
                $recipient->update([
                    'title' => $title,
                    'message' => $message,
                    'url' => $url,
                ]);
            }

            $this->logDelivery($notification, 'in_app', $email !== '' ? $email : 'candidat#'.$candidat->getKey(), 'sent', null, 'candidat', (int) $candidat->getKey());
        }

        if (($defaults['mail'] ?? false) && $email !== '') {
            $this->sendMail(
                $notification,
                $email,
                'candidat',
                (int) $candidat->getKey(),
                $sentEmails,
                $title,
                $message,
                $url
            );
        }

        if (($defaults['whatsapp'] ?? false) && $phone !== '') {
            $this->sendWhatsApp($notification, $phone, $message, 'candidat', (int) $candidat->getKey());
        }
    }

    protected function sendMail(
        PlatformNotification $notification,
        string $email,
        ?string $recipientType,
        ?int $recipientId,
        array &$sentEmails,
        ?string $title = null,
        ?string $message = null,
        ?string $url = null
    ): void {
        $key = strtolower($email);
        if (isset($sentEmails[$key])) {
            return;
        }
        $sentEmails[$key] = true;

        try {
            Mail::to($email)->send(new PlatformNotificationMail($notification, null, $title, $message, $url));
            $this->logDelivery($notification, 'mail', $email, 'sent', null, $recipientType, $recipientId, now());
        } catch (\Throwable $e) {
            Log::warning('[Notifications] Échec d\'envoi e-mail.', [
                'notification_id' => $notification->id,
                'recipient' => $email,
                'error' => $e->getMessage(),
            ]);
            $this->logDelivery($notification, 'mail', $email, 'failed', $e->getMessage(), $recipientType, $recipientId);
        }
    }

    protected function sendWhatsApp(
        PlatformNotification $notification,
        string $phone,
        string $message,
        ?string $recipientType,
        ?int $recipientId
    ): void {
        try {
            $sent = $this->whatsApp->send($phone, $message);
            $this->logDelivery(
                $notification,
                'whatsapp',
                $phone,
                $sent ? 'sent' : 'failed',
                $sent ? null : 'Envoi WhatsApp impossible (numéro invalide ou service non configuré).',
                $recipientType,
                $recipientId,
                $sent ? now() : null
            );
        } catch (\Throwable $e) {
            Log::warning('[Notifications] Échec d\'envoi WhatsApp.', [
                'notification_id' => $notification->id,
                'recipient' => $phone,
                'error' => $e->getMessage(),
            ]);
            $this->logDelivery($notification, 'whatsapp', $phone, 'failed', $e->getMessage(), $recipientType, $recipientId);
        }
    }

    protected function logDelivery(
        PlatformNotification $notification,
        string $channel,
        string $recipient,
        string $status,
        ?string $error = null,
        ?string $recipientType = null,
        ?int $recipientId = null,
        $sentAt = null
    ): void {
        try {
            PlatformNotificationDelivery::updateOrCreate(
                [
                    'platform_notification_id' => $notification->id,
                    'channel' => $channel,
                    'recipient' => $recipient,
                ],
                [
                    'recipient_type' => $recipientType,
                    'recipient_id' => $recipientId,
                    'status' => $status,
                    'error' => $error,
                    'sent_at' => $sentAt,
                ]
            );
        } catch (\Throwable) {
        }
    }

    protected function tablesAvailable(): bool
    {
        try {
            return Schema::hasTable('platform_notifications')
                && Schema::hasTable('platform_notification_recipients')
                && Schema::hasTable('platform_notification_deliveries')
                && Schema::hasTable('notification_preferences')
                && Schema::hasTable('notification_emails');
        } catch (\Throwable) {
            return false;
        }
    }
}
