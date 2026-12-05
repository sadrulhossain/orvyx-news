<?php

namespace App\Models;

use App\Enums\ArticleStatus;
use App\Models\Concerns\HasSecondLanguage;
use App\Services\HtmlSanitizer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A news article. `body` holds rich-text HTML, sanitised on every write (see HtmlSanitizer).
 *
 * @property ArticleStatus $status
 * @property Carbon|null $published_at
 */
#[Fillable([
    'category_id', 'author_id', 'title', 'title_2nd', 'slug', 'summary', 'summary_2nd', 'body', 'body_2nd',
    'image_caption', 'image_caption_2nd', 'status', 'published_at', 'is_featured', 'is_breaking',
    'seo_title', 'seo_title_2nd', 'seo_description', 'seo_description_2nd', 'image',
])]
class Article extends Model
{
    use HasSecondLanguage;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => ArticleStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'is_breaking' => 'boolean',
            'view_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Publishing sets the time when none is given; a future time means "scheduled", a past one means "published".
        static::saving(function (Article $article): void {
            if (! in_array($article->status, [ArticleStatus::Published, ArticleStatus::Scheduled], true)) {
                return;
            }

            if ($article->published_at === null) {
                $article->published_at = now();
            }

            $article->status = $article->published_at->isFuture() ? ArticleStatus::Scheduled : ArticleStatus::Published;
        });

        // Keep the previous text each time the title or body changes.
        static::updating(function (Article $article): void {
            if (! $article->isDirty(['title', 'title_2nd', 'body', 'body_2nd'])) {
                return;
            }

            $article->revisions()->create([
                'user_id' => request()->user()?->getKey(),
                'title' => $article->getOriginal('title'),
                'title_2nd' => $article->getOriginal('title_2nd'),
                'body' => $article->getOriginal('body'),
                'body_2nd' => $article->getOriginal('body_2nd'),
            ]);
        });
    }

    /** @return Attribute<string|null, string|null> */
    protected function body(): Attribute
    {
        return Attribute::set(fn (?string $html) => app(HtmlSanitizer::class)->clean($html));
    }

    /** @return Attribute<string|null, string|null> */
    protected function body2nd(): Attribute
    {
        return Attribute::set(fn (?string $html) => app(HtmlSanitizer::class)->clean($html));
    }

    /**
     * Visible to readers: published, or scheduled with its time passed.
     *
     * @param  Builder<Article>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->whereIn('status', [ArticleStatus::Published->value, ArticleStatus::Scheduled->value])
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /** What readers and editors see: a scheduled article whose time has passed is published. */
    public function effectiveStatus(): ArticleStatus
    {
        if ($this->status === ArticleStatus::Scheduled && $this->published_at !== null && $this->published_at->isPast()) {
            return ArticleStatus::Published;
        }

        return $this->status;
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<Author, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /** @return HasMany<ArticleRevision, $this> */
    public function revisions(): HasMany
    {
        return $this->hasMany(ArticleRevision::class);
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }
}
