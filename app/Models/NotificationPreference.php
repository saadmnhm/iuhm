<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationPreference extends Model
{
    protected $table = 'notification_preferences';

    protected $fillable = [
        'user_id',
        'event_key',
        'in_app',
        'mail',
        'whatsapp',
    ];

    protected $casts = [
        'in_app' => 'boolean',
        'mail' => 'boolean',
        'whatsapp' => 'boolean',
    ];
}
