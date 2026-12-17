<?php

namespace App\Models;

use App\Models\Concerns\HasGallery;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\ResolvesMediaUrls;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Actualite extends Model
{
    use HasGallery, HasSeo, ResolvesMediaUrls, SoftDeletes;

    protected $table = 'actualite';

    protected $fillable = [
        'title',
        'title_ar',
        'slug',
        'excerpt',
        'excerpt_ar',
        'content',
        'content_ar',
        'image',
        'gallery',
        'category',
        'tags',
        'is_published',
        'published_at',
        'author_id',
        'views_count',
        'seo_title', 'meta_description', 'meta_keywords', 'canonical_url', 'focus_keyword',
        'robots_index', 'robots_follow',
        'og_title', 'og_description', 'og_image', 'og_type',
        'twitter_card', 'twitter_title', 'twitter_description', 'twitter_image',
        'seo_image', 'schema_type', 'schema_data',
        'seo_author_name', 'seo_publisher_name', 'schema_published_at', 'schema_modified_at',
        'breadcrumb_label', 'breadcrumb_enabled',
    ];

    protected $casts = [
        'gallery' => 'array',
        'tags' => 'array',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'robots_index' => 'boolean',
        'robots_follow' => 'boolean',
        'breadcrumb_enabled' => 'boolean',
        'schema_data' => 'array',
        'schema_published_at' => 'datetime',
        'schema_modified_at' => 'datetime',
    ];

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true)->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /**
     * Get the localized value of a field based on the current locale.
     */
    public function getLocalized(string $field): ?string
    {
        $locale = app()->getLocale();
        $localizedField = $field.'_ar';

        if ($locale === 'ar' && filled($this->{$localizedField})) {
            return $this->{$localizedField};
        }

        return $this->{$field};
    }

    /**
     * Get the translated content based on the current locale.
     */
    public function getTranslatedContent(): ?string
    {
        return $this->getLocalized('content');
    }

    /**
     * Public URL of the cover image (null when no image is stored).
     */
    public function getImageUrlAttribute(): ?string
    {
        return $this->resolveMediaUrl($this->image);
    }

    /**
     * Estimated reading time in minutes, based on the localized content.
     */
    public function getReadingTimeAttribute(): int
    {
        $words = Str::wordCount(strip_tags((string) $this->getTranslatedContent()));

        return max(1, (int) ceil($words / 200));
    }

    /**
     * Human readable category label for public pages.
     */
    public function getCategoryLabelAttribute(): ?string
    {
        if (blank($this->category)) {
            return null;
        }

        $key = 'ui.category_'.$this->category;
        $translated = __($key);

        return $translated === $key ? Str::headline($this->category) : $translated;
    }

    /**
     * Published news items that share a category or tags with this one.
     * Falls back to the most recent news so the section is never empty.
     */
    public function relatedActualites(int $limit = 3): Collection
    {
        $query = static::published()->where('id', '!=', $this->getKey());
        $hasCriteria = false;

        $query->where(function ($q) use (&$hasCriteria) {
            if (filled($this->category)) {
                $q->where('category', $this->category);
                $hasCriteria = true;
            }

            foreach ((array) $this->tags as $tag) {
                if (blank($tag)) {
                    continue;
                }

                $q->orWhere('tags', 'like', '%'.$tag.'%');
                $hasCriteria = true;
            }
        });

        $related = $hasCriteria
            ? $query->latest('published_at')->limit($limit)->get()
            : collect();

        if ($related->count() < $limit) {
            $exclude = $related->pluck('id')->push($this->getKey())->all();

            $related = $related->merge(
                static::published()
                    ->whereNotIn('id', $exclude)
                    ->latest('published_at')
                    ->limit($limit - $related->count())
                    ->get()
            );
        }

        return $related->take($limit)->values();
    }

    public static function generateSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'actualite';
        $slug = $base;
        $suffix = 2;

        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    public function seoContentType(): string
    {
        return 'actualite';
    }

    public function seoRouteName(): string
    {
        return 'actualite.show';
    }

    public function seoContentTitle(): string
    {
        return (string) $this->getLocalized('title');
    }

    public function seoContentExcerpt(): ?string
    {
        return $this->getLocalized('excerpt');
    }

    public function seoContentHtml(): ?string
    {
        return $this->getTranslatedContent();
    }

    public function seoContentImageUrl(): ?string
    {
        return $this->image_url;
    }

    /**
     * @return array{label: string, url: string}
     */
    public function seoBreadcrumbSection(): array
    {
        return [
            'label' => __('ui.nav_news'),
            'url' => route('actualite.index'),
        ];
    }
}
