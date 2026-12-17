<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationEmail extends Model
{
    protected $table = 'notification_emails';

    protected $fillable = [
        'email',
        'label',
        'is_active',
        'events',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'events' => 'array',
    ];

    /**
     * Whether this address should receive a given event.
     */
    public function receivesEvent(string $eventKey): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $events = $this->events;
        if ($events === null || $events === []) {
            return true;
        }

        return in_array($eventKey, $events, true);
    }
}
