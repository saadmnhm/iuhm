<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DynamicFormTableRow extends Model
{
    protected $fillable = [
        'dynamic_form_table_id', 'label', 'label_ar',
        'is_heading', 'indent', 'calculation', 'total_sign', 'sort_order',
    ];

    protected $casts = [
        'is_heading' => 'boolean',
        'indent' => 'integer',
        'calculation' => 'array',
        'total_sign' => 'integer',
    ];

    public function table(): BelongsTo
    {
        return $this->belongsTo(DynamicFormTable::class, 'dynamic_form_table_id');
    }

    public function isComputed(): bool
    {
        return is_array($this->calculation)
            && filled($this->calculation['source_table_key'] ?? null);
    }

    public function sourceTableKey(): ?string
    {
        return $this->isComputed() ? (string) $this->calculation['source_table_key'] : null;
    }

    public function multiplier(): float
    {
        if (! is_array($this->calculation) || ! array_key_exists('multiplier', $this->calculation)) {
            return 1.0;
        }

        return (float) $this->calculation['multiplier'];
    }

    public function totalSign(): int
    {
        return (int) ($this->total_sign ?? 1) === -1 ? -1 : 1;
    }
}
