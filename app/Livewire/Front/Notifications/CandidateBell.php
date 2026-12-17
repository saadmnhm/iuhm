<?php

namespace App\Livewire\Front\Notifications;

use App\Models\PlatformNotificationRecipient;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class CandidateBell extends Component
{
    public bool $open = false;

    public function toggle(): void
    {
        $this->open = ! $this->open;
    }

    public function close(): void
    {
        $this->open = false;
    }

    public function markAllRead(): void
    {
        PlatformNotificationRecipient::query()
            ->where('recipient_type', 'candidat')
            ->where('recipient_id', Auth::guard('candidat')->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function openNotification(int $recipientId)
    {
        $recipient = PlatformNotificationRecipient::query()
            ->with('notification')
            ->where('recipient_type', 'candidat')
            ->where('recipient_id', Auth::guard('candidat')->id())
            ->find($recipientId);

        if (! $recipient) {
            return null;
        }

        if (! $recipient->read_at) {
            $recipient->update(['read_at' => now()]);
        }

        $url = $recipient->displayUrl();
        if ($url) {
            $this->close();

            return redirect()->to($url);
        }

        return null;
    }

    public function render(): View
    {
        $candidatId = Auth::guard('candidat')->id();

        $unread = $candidatId ? app(NotificationService::class)->unreadCountForCandidat((int) $candidatId) : 0;

        $notifications = $candidatId
            ? PlatformNotificationRecipient::query()
                ->with('notification')
                ->where('recipient_type', 'candidat')
                ->where('recipient_id', $candidatId)
                ->whereHas('notification')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(8)
                ->get()
            : collect();

        return view('livewire.candidat.notifications.candidate-bell', [
            'unread' => $unread,
            'notifications' => $notifications,
        ]);
    }
}
