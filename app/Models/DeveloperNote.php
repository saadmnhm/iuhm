<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * A release note written by a developer about a new app feature.
 *
 * Published notes become "notifications" for administrators: a note is unread
 * until the user has a matching row in developer_note_reads.
 */
class DeveloperNote extends BaseModel
{
    protected $fillable = [
        'title', 'version', 'category', 'body', 'created_by', 'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    /** Note kinds shown as a label + colour in the UI. */
    public const CATEGORIES = [
        'feature' => 'Nouvelle fonctionnalité',
        'improvement' => 'Amélioration',
        'fix' => 'Correction',
        'maintenance' => 'Maintenance',
    ];

    public function author()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reads()
    {
        return $this->hasMany(DeveloperNoteRead::class);
    }

    /** Notes visible to administrators (published and not scheduled in the future). */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeUnreadBy(Builder $query, User|int|null $user): Builder
    {
        $userId = $user instanceof User ? $user->getKey() : $user;

        if (! $userId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereDoesntHave('reads', function (Builder $reads) use ($userId) {
            $reads->where('user_id', $userId);
        });
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at <= now();
    }

    public function isScheduled(): bool
    {
        return $this->published_at !== null && $this->published_at > now();
    }

    public function getExcerptAttribute(): string
    {
        return Str::limit(trim(strip_tags((string) $this->body)), 180);
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }

    public static function available(): bool
    {
        try {
            return Schema::hasTable('developer_notes')
                && Schema::hasTable('developer_note_reads');
        } catch (\Throwable) {
            return false;
        }
    }

    public static function unreadCountFor(?User $user): int
    {
        if (! $user || ! static::available()) {
            return 0;
        }

        return static::query()->published()->unreadBy($user)->count();
    }

    /** Unread published notes for a user, newest first. */
    public static function unreadFor(?User $user, int $limit = 10)
    {
        if (! $user || ! static::available()) {
            return collect();
        }

        return static::query()
            ->published()
            ->unreadBy($user)
            ->latest('published_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Mark one note (or every published note when $noteId is null) as read.
     */
    public static function markReadBy(?User $user, ?int $noteId = null): void
    {
        if (! $user || ! static::available()) {
            return;
        }

        $query = static::query()->published();
        if ($noteId !== null) {
            $query->whereKey($noteId);
        }

        foreach ($query->pluck('id') as $id) {
            DeveloperNoteRead::firstOrCreate(
                ['developer_note_id' => $id, 'user_id' => $user->getKey()],
                ['read_at' => now()]
            );
        }
    }

    public static function markAllReadFor(?User $user): void
    {
        static::markReadBy($user);
    }
}
