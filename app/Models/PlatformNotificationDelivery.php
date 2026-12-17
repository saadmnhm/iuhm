<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformNotificationDelivery extends Model
{
    protected $table = 'platform_notification_deliveries';

    protected $fillable = [
        'platform_notification_id',
        'channel',
        'recipient_type',
        'recipient_id',
        'recipient',
        'status',
        'error',
        'sent_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public function notification(): BelongsTo
    {
        return $this->belongsTo(PlatformNotification::class, 'platform_notification_id');
    }

    public function channelLabel(): string
    {
        return match ($this->channel) {
            'in_app' => 'Application',
            'mail' => 'E-mail',
            'whatsapp' => 'WhatsApp',
            default => $this->channel,
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'sent' => 'Envoyé',
            'failed' => 'Échec',
            'skipped' => 'Ignoré',
            default => 'En attente',
        };
    }
}
