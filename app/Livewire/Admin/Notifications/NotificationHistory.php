<?php

namespace App\Livewire\Admin\Notifications;

use App\Livewire\Concerns\ChecksPermissions;
use App\Models\PlatformNotificationDelivery;
use App\Services\NotificationService;
use App\Support\Params;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin', ['header' => 'Historique des notifications'])]
class NotificationHistory extends Component
{
    use ChecksPermissions;
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'event')]
    public string $eventFilter = 'all';

    #[Url(as: 'canal')]
    public string $channelFilter = 'all';

    #[Url(as: 'statut')]
    public string $statusFilter = 'all';

    protected $paginationTheme = 'tailwind';

    public function mount(): void
    {
        $this->ensureCan('notifications', 'view', 'historique');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingEventFilter(): void
    {
        $this->resetPage();
    }

    public function updatingChannelFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'eventFilter', 'channelFilter', 'statusFilter']);
        $this->resetPage();
    }

    public function render(NotificationService $notifications)
    {
        $query = PlatformNotificationDelivery::query()
            ->with('notification')
            ->whereHas('notification');

        $term = trim($this->search);
        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(function ($q) use ($like) {
                $q->where('recipient', 'like', $like)
                    ->orWhereHas('notification', function ($nq) use ($like) {
                        $nq->where('title', 'like', $like)->orWhere('message', 'like', $like);
                    });
            });
        }

        if ($this->eventFilter !== 'all' && $this->eventFilter !== '') {
            $query->whereHas('notification', fn ($q) => $q->where('event_key', $this->eventFilter));
        }

        if ($this->channelFilter !== 'all' && $this->channelFilter !== '') {
            $query->where('channel', $this->channelFilter);
        }

        if ($this->statusFilter !== 'all' && $this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        $deliveries = $query->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(Params::perPage('default', 20));

        $stats = [
            'total' => PlatformNotificationDelivery::count(),
            'sent' => PlatformNotificationDelivery::where('status', 'sent')->count(),
            'failed' => PlatformNotificationDelivery::where('status', 'failed')->count(),
        ];

        return view('livewire.admin.notifications.notification-history', [
            'deliveries' => $deliveries,
            'events' => $notifications->events(),
            'stats' => $stats,
        ]);
    }
}
