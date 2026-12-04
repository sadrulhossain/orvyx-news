<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An article pinned to a place on the homepage. The slots and their sizes are fixed here. */
#[Fillable(['slot', 'position', 'article_id'])]
class HomepageSlot extends Model
{
    /** Slot key => [label, maximum articles]. */
    public const SLOTS = [
        'lead' => ['Lead story', 1],
        'top_stories' => ['Top stories', 5],
        'editors_picks' => ["Editor's picks", 4],
    ];

    /** @return BelongsTo<Article, $this> */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
