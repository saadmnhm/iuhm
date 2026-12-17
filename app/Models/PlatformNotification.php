<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlatformNotification extends Model
{
    protected $table = 'platform_notifications';

    protected $fillable = [
        'event_key',
        'title',
        'message',
        'url',
        'icon',
        'level',
        'subject_type',
        'subject_id',
        'data',
        'dedupe_key',
    ];

    protected $casts = [
        'data' => 'array',
    ];

    public function recipients(): HasMany
    {
        return $this->hasMany(PlatformNotificationRecipient::class, 'platform_notification_id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(PlatformNotificationDelivery::class, 'platform_notification_id');
    }

    public function subject()
    {
        if (! $this->subject_type || ! $this->subject_id || ! class_exists($this->subject_type)) {
            return null;
        }

        return $this->subject_type::find($this->subject_id);
    }

    public function eventLabel(): string
    {
        $events = (array) config('notification_events.events', []);
        $label = $events[$this->event_key]['label'] ?? null;

        return is_string($label) && $label !== '' ? $label : $this->event_key;
    }

    public function levelClasses(): string
    {
        return match ($this->level) {
            'success' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'warning' => 'bg-amber-50 text-amber-700 border-amber-200',
            'danger', 'error' => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-sky-50 text-sky-700 border-sky-200',
        };
    }
}
