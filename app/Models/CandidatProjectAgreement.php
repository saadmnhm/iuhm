<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidatProjectAgreement extends Model
{
    use HasFactory;

    protected $fillable = [
        'candidat_id',
        'project_id',
        'agreed_at',
        'agreed_ip',
        'project_idea',
        'how_knew',
    ];

    protected $casts = [
        'agreed_at' => 'datetime',
    ];

    public function candidat(): BelongsTo
    {
        return $this->belongsTo(Candidat::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(ProjectsList::class, 'project_id');
    }
}
