<?php

namespace App\Livewire\Front\Notifications;

use App\Models\PlatformNotificationRecipient;
use App\Support\Params;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class NotificationCenter extends Component
{
    use WithPagination;

    public string $statusFilter = 'all';

    protected $paginationTheme = 'tailwind';

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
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

        $url = $recipient->displayUrl();
        if ($url) {
            return redirect()->to($url);
        }

        return null;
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

    public function markAllAsRead(): void
    {
        PlatformNotificationRecipient::query()
            ->where('recipient_type', 'candidat')
            ->where('recipient_id', Auth::guard('candidat')->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        session()->flash('success', 'Toutes vos notifications ont été marquées comme lues.');
    }

    protected function findOwnRecipient(int $recipientId): ?PlatformNotificationRecipient
    {
        return PlatformNotificationRecipient::query()
            ->where('recipient_type', 'candidat')
            ->where('recipient_id', Auth::guard('candidat')->id())
            ->find($recipientId);
    }

    public function render()
    {
        $query = PlatformNotificationRecipient::query()
            ->with('notification')
            ->where('recipient_type', 'candidat')
            ->where('recipient_id', Auth::guard('candidat')->id())
            ->whereHas('notification');

        if ($this->statusFilter === 'unread') {
            $query->whereNull('read_at');
        } elseif ($this->statusFilter === 'read') {
            $query->whereNotNull('read_at');
        }

        $recipients = $query->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(Params::perPage('default', 10));

        $unreadCount = PlatformNotificationRecipient::query()
            ->where('recipient_type', 'candidat')
            ->where('recipient_id', Auth::guard('candidat')->id())
            ->whereNull('read_at')
            ->count();

        return view('livewire.candidat.notifications.notification-center', [
            'recipients' => $recipients,
            'unreadCount' => $unreadCount,
        ])->layout('layouts.app', ['title' => 'Notifications', 'pageTitle' => 'Notifications']);
    }
}
