<?php

namespace App\Livewire\Admin\Notifications;

use App\Models\DeveloperNote;
use App\Models\DeveloperNoteRead;
use App\Models\Role;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Admin notification bell. Currently backed by developer notes: every
 * published note is a notification until the administrator opens it.
 * The red dot + badge are driven by the per-user unread count.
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
    }

    public function render(): View
    {
        $user = auth()->user();
        $canView = $user && Role::canAccessAction($user, 'developer_notes', 'view');

        $notes = collect();
        $selected = null;
        $unread = 0;

        if ($canView && DeveloperNote::available()) {
            $unread = DeveloperNote::unreadCountFor($user);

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

        return view('livewire.admin.notifications.notification-bell', [
            'notes' => $notes,
            'selected' => $selected,
            'unread' => $unread,
            'canView' => $canView,
        ]);
    }
}
