<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The title and body an article had before an edit. Written by Article's `updating` hook, never edited. */
#[Fillable(['user_id', 'title', 'title_2nd', 'body', 'body_2nd'])]
class ArticleRevision extends Model
{
    public const UPDATED_AT = null;

    /** @return BelongsTo<Article, $this> */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
