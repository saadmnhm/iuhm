<?php

namespace App\Livewire\Admin\Notifications;

use App\Livewire\Concerns\ChecksPermissions;
use App\Models\AuditLog;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Services\NotificationService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['header' => 'Paramètres des notifications'])]
class NotificationSettings extends Component
{
    use ChecksPermissions;

    /**
     * Event keys contain dots (e.g. "form.submitted"), which Livewire treats as
     * nested paths. They are stored under an encoded key in the component state.
     *
     * @var array<string, array{in_app: bool, mail: bool, whatsapp: bool}>
     */
    public array $preferences = [];

    public static function encodeKey(string $eventKey): string
    {
        return str_replace('.', '__', $eventKey);
    }

    public function mount(NotificationService $notifications): void
    {
        $this->ensureCan('notifications', 'view', 'parametres');

        $user = auth()->user();
        foreach ($notifications->events() as $eventKey => $event) {
            $this->preferences[self::encodeKey($eventKey)] = $notifications->preferenceFor($user, $eventKey);
        }
    }

    public function save(NotificationService $notifications): void
    {
        $this->ensureCan('notifications', 'edit', 'parametres');

        $definitions = $notifications->events();
        $userId = auth()->id();

        foreach ($this->preferences as $encodedKey => $channels) {
            $eventKey = str_replace('__', '.', (string) $encodedKey);
            if (! array_key_exists($eventKey, $definitions) || ! is_array($channels)) {
                continue;
            }

            NotificationPreference::updateOrCreate(
                ['user_id' => $userId, 'event_key' => $eventKey],
                [
                    'in_app' => (bool) ($channels['in_app'] ?? false),
                    'mail' => (bool) ($channels['mail'] ?? false),
                    'whatsapp' => (bool) ($channels['whatsapp'] ?? false),
                ]
            );
        }

        try {
            AuditLog::record('update', 'Paramètres de notification personnels mis à jour', [
                'module' => 'notifications',
                'category' => 'parametres',
                'subject_type' => User::class,
                'subject_id' => $userId,
            ]);
        } catch (\Throwable) {
        }

        session()->flash('success', 'Vos préférences de notification ont été enregistrées.');
        $this->dispatch('notify', type: 'success', message: 'Préférences enregistrées.');
    }

    public function resetDefaults(NotificationService $notifications): void
    {
        $this->ensureCan('notifications', 'edit', 'parametres');

        NotificationPreference::where('user_id', auth()->id())->delete();

        foreach ($notifications->events() as $eventKey => $event) {
            $defaults = $event['defaults'] ?? ['in_app' => true, 'mail' => false, 'whatsapp' => false];
            $this->preferences[self::encodeKey($eventKey)] = [
                'in_app' => (bool) ($defaults['in_app'] ?? true),
                'mail' => (bool) ($defaults['mail'] ?? false),
                'whatsapp' => (bool) ($defaults['whatsapp'] ?? false),
            ];
        }

        session()->flash('success', 'Les préférences ont été réinitialisées aux valeurs par défaut.');
    }

    public function render(NotificationService $notifications)
    {
        return view('livewire.admin.notifications.notification-settings', [
            'events' => $notifications->events(),
            'canEdit' => $this->canModuleAction('notifications', 'edit', 'parametres'),
        ]);
    }
}
