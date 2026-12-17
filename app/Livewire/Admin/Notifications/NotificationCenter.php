<?php

namespace App\Livewire\Admin\Notifications;

use App\Livewire\Concerns\ChecksPermissions;
use App\Models\PlatformNotificationRecipient;
use App\Services\NotificationService;
use App\Support\Params;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin', ['header' => 'Centre de notifications'])]
class NotificationCenter extends Component
{
    use ChecksPermissions;
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'event')]
    public string $eventFilter = 'all';

    #[Url(as: 'etat')]
    public string $statusFilter = 'all';

    protected $paginationTheme = 'tailwind';

    public function mount(): void
    {
        $this->ensureCan('notifications', 'view', 'centre');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingEventFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'eventFilter', 'statusFilter']);
        $this->resetPage();
    }

    public function markAsRead(int $recipientId): void
    {
        $recipient = $this->findOwnRecipient($recipientId);
        if ($recipient && ! $recipient->read_at) {
            $recipient->update(['read_at' => now()]);
        }
    }

    public function markAsUnread(int $recipientId): void
    {
        $recipient = $this->findOwnRecipient($recipientId);
        if ($recipient) {
            $recipient->update(['read_at' => null]);
        }
    }

    public function openNotification(int $recipientId)
    {
        $recipient = $this->findOwnRecipient($recipientId);
        if (! $recipient) {
            return null;
        }

        if (! $recipient->read_at) {
            $recipient->update(['read_at' => now()]);
        }

        $url = $recipient->notification?->url;
        if ($url) {
            return redirect()->to($url);
        }

        return null;
    }

    public function markAllAsRead(): void
    {
        PlatformNotificationRecipient::query()
            ->where('recipient_type', 'user')
            ->where('recipient_id', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        session()->flash('success', 'Toutes les notifications ont été marquées comme lues.');
    }

    protected function findOwnRecipient(int $recipientId): ?PlatformNotificationRecipient
    {
        return PlatformNotificationRecipient::query()
            ->where('recipient_type', 'user')
            ->where('recipient_id', auth()->id())
            ->find($recipientId);
    }

    public function render()
    {
        $baseQuery = PlatformNotificationRecipient::query()
            ->with('notification')
            ->where('recipient_type', 'user')
            ->where('recipient_id', auth()->id())
            ->whereHas('notification');

        $term = trim($this->search);
        if ($term !== '') {
            $like = '%'.$term.'%';
            $baseQuery->whereHas('notification', function ($q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('message', 'like', $like)
                    ->orWhere('event_key', 'like', $like);
            });
        }

        if ($this->eventFilter !== 'all' && $this->eventFilter !== '') {
            $baseQuery->whereHas('notification', fn ($q) => $q->where('event_key', $this->eventFilter));
        }

        if ($this->statusFilter === 'unread') {
            $baseQuery->whereNull('read_at');
        } elseif ($this->statusFilter === 'read') {
            $baseQuery->whereNotNull('read_at');
        }

        $recipients = $baseQuery->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(Params::perPage('default', 15));

        $unreadCount = PlatformNotificationRecipient::query()
            ->where('recipient_type', 'user')
            ->where('recipient_id', auth()->id())
            ->whereNull('read_at')
            ->count();

        $totalCount = PlatformNotificationRecipient::query()
            ->where('recipient_type', 'user')
            ->where('recipient_id', auth()->id())
            ->count();

        return view('livewire.admin.notifications.notification-center', [
            'recipients' => $recipients,
            'events' => app(NotificationService::class)->events(),
            'unreadCount' => $unreadCount,
            'totalCount' => $totalCount,
            'canEdit' => $this->canModuleAction('notifications', 'edit', 'centre'),
        ]);
    }
}
