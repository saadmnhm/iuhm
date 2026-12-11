<?php

namespace App\Models;

class DeveloperNoteRead extends BaseModel
{
    protected $fillable = [
        'developer_note_id', 'user_id', 'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function note()
    {
        return $this->belongsTo(DeveloperNote::class, 'developer_note_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
