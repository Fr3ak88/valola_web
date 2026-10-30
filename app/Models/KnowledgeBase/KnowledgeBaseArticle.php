<?php

namespace App\Models\KnowledgeBase;

use App\Models\Catalog\Produkt;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Laravel\Scout\Attributes\SearchUsingFullText;
use Laravel\Scout\Searchable;

class KnowledgeBaseArticle extends Model
{
    use BelongsToTenant, Searchable;

    protected $table = 'kb_articles';

    protected $fillable = [
        'user_id',
        'product_id',
        'title',
        'slug',
        'content',
        'is_public',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'is_published' => 'boolean',
            'views_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $article) {
            $baseSlug = Str::slug($article->title) ?: 'artikel';
            $slug = $baseSlug;
            $suffix = 2;

            while (static::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$suffix}";
                $suffix++;
            }

            $article->slug = $slug;
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Produkt::class);
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true)->where('is_published', true);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    #[SearchUsingFullText(['title', 'content'])]
    public function toSearchableArray(): array
    {
        return [
            'title' => $this->title,
            'content' => $this->content,
        ];
    }
}
