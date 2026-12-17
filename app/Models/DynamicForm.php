<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DynamicForm extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title',
        'title_ar',
        'introduction',
        'introduction_ar',
        'slug',
        'icon',
        'color',
        'bg_color',
        'is_active',
        'has_steps',
        'sort_order',
        'has_introduction',
        'introduction_title',
        'introduction_title_ar',
        'introduction_content',
        'introduction_content_ar',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'has_steps' => 'boolean',
        'has_introduction' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function ($form) {
            if (empty($form->slug)) {
                $form->slug = static::generateSlug((string) $form->title);
            }
        });
    }

    public static function generateSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'formulaire';
        $slug = $base;
        $suffix = 2;

        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    public function steps(): HasMany
    {
        return $this->hasMany(DynamicFormStep::class)->orderBy('step_number');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(DynamicFormSubmission::class);
    }

    public function getTotalFieldsAttribute(): int
    {
        return $this->steps->sum(function ($step) {
            return $step->fields->count();
        });
    }

    public function getTotalTablesAttribute(): int
    {
        return $this->steps->sum(function ($step) {
            return $step->tables->count();
        });
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }
}
