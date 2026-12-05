<?php

namespace App\Models;

use App\Enums\CommentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A reader comment on an article. Plain text only; new comments wait for a moderator.
 *
 * @property CommentStatus $status
 */
#[Fillable(['article_id', 'name', 'email', 'body', 'status'])]
class Comment extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => CommentStatus::class];
    }

    /** @return BelongsTo<Article, $this> */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
