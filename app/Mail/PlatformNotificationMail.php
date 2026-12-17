<?php

namespace App\Mail;

use App\Models\PlatformNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PlatformNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public PlatformNotification $platformNotification,
        public ?string $recipientLabel = null,
        public ?string $titleOverride = null,
        public ?string $messageOverride = null,
        public ?string $urlOverride = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '['.config('app.name', 'Espace Zettat').'] '.($this->titleOverride ?? $this->platformNotification->title),
        );
    }

    public function content(): Content
    {
        $url = $this->urlOverride ?? $this->platformNotification->url;

        return new Content(
            view: 'emails.notifications.platform',
            with: [
                'notification' => $this->platformNotification,
                'mailTitle' => $this->titleOverride ?? $this->platformNotification->title,
                'mailMessage' => $this->messageOverride ?? $this->platformNotification->message,
                'eventLabel' => $this->platformNotification->eventLabel(),
                'actionUrl' => $url
                    ? (str_starts_with($url, 'http') ? $url : url($url))
                    : null,
            ],
        );
    }
}
