<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformNotificationRecipient extends Model
{
    protected $table = 'platform_notification_recipients';

    protected $fillable = [
        'platform_notification_id',
        'recipient_type',
        'recipient_id',
        'title',
        'message',
        'url',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function notification(): BelongsTo
    {
        return $this->belongsTo(PlatformNotification::class, 'platform_notification_id');
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function displayTitle(): string
    {
        $title = trim((string) ($this->title ?? ''));

        return $title !== '' ? $title : (string) ($this->notification?->title ?? '');
    }

    public function displayMessage(): string
    {
        $message = trim((string) ($this->message ?? ''));

        return $message !== '' ? $message : (string) ($this->notification?->message ?? '');
    }

    public function displayUrl(): ?string
    {
        $url = trim((string) ($this->url ?? ''));

        return $url !== '' ? $url : $this->notification?->url;
    }
}
