<?php

namespace App\Livewire\Admin\Notifications;

use App\Models\DeveloperNote;
use App\Models\DeveloperNoteRead;
use App\Models\PlatformNotificationRecipient;
use App\Models\Role;
use App\Services\NotificationService;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Admin notification bell.
 *
 * Shows the platform notifications (forms submitted, new candidates, documents,
 * approvals/refusals, profile validation…) for the current administrator, plus
 * the published developer notes. The red dot + badge are driven by the total
 * unread count.
 */
class NotificationBell extends Component
{
    public bool $open = false;

    public ?int $selectedId = null;

    public function toggle(): void
    {
        $this->open = ! $this->open;
        if (! $this->open) {
            $this->selectedId = null;
        }
    }

    public function close(): void
    {
        $this->open = false;
        $this->selectedId = null;
    }

    public function openNote(int $id): void
    {
        $this->selectedId = $id;
        DeveloperNote::markReadBy(auth()->user(), $id);
    }

    public function back(): void
    {
        $this->selectedId = null;
    }

    public function markAllRead(): void
    {
        DeveloperNote::markAllReadFor(auth()->user());

        PlatformNotificationRecipient::query()
            ->where('recipient_type', 'user')
            ->where('recipient_id', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function openPlatformNotification(int $recipientId)
    {
        $recipient = PlatformNotificationRecipient::query()
            ->with('notification')
            ->where('recipient_type', 'user')
            ->where('recipient_id', auth()->id())
            ->find($recipientId);

        if (! $recipient) {
            return null;
        }

        if (! $recipient->read_at) {
            $recipient->update(['read_at' => now()]);
        }

        $url = $recipient->notification?->url;
        if ($url) {
            $this->close();

            return redirect()->to($url);
        }

        return null;
    }

    public function render(): View
    {
        $user = auth()->user();
        $canView = $user && Role::canAccessAction($user, 'developer_notes', 'view');
        $canViewPlatform = $user && Role::canAccessAction($user, 'notifications', 'view');

        $notes = collect();
        $selected = null;
        $unreadNotes = 0;
        $platformNotifications = collect();
        $unreadPlatform = 0;

        if ($canView && DeveloperNote::available()) {
            $unreadNotes = DeveloperNote::unreadCountFor($user);

            $notes = DeveloperNote::query()
                ->published()
                ->with('author')
                ->latest('published_at')
                ->limit(8)
                ->get();

            $readIds = DeveloperNoteRead::query()
                ->where('user_id', $user->getKey())
                ->pluck('developer_note_id')
                ->flip();

            $notes->each(function (DeveloperNote $note) use ($readIds) {
                $note->setAttribute('read_by_me', $readIds->has($note->id));
            });

            if ($this->selectedId) {
                $selected = DeveloperNote::query()
                    ->published()
                    ->with('author')
                    ->find($this->selectedId);
            }
        }

        if ($canViewPlatform) {
            $unreadPlatform = app(NotificationService::class)->unreadCountForUser($user);

            $platformNotifications = PlatformNotificationRecipient::query()
                ->with('notification')
                ->where('recipient_type', 'user')
                ->where('recipient_id', $user->getKey())
                ->whereHas('notification')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(8)
                ->get();
        }

        return view('livewire.admin.notifications.notification-bell', [
            'notes' => $notes,
            'selected' => $selected,
            'unread' => $unreadNotes + $unreadPlatform,
            'canView' => $canView || $canViewPlatform,
            'canViewPlatform' => $canViewPlatform,
            'canViewNotes' => $canView,
            'platformNotifications' => $platformNotifications,
            'unreadPlatform' => $unreadPlatform,
            'unreadNotes' => $unreadNotes,
        ]);
    }
}
