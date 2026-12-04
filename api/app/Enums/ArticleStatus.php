<?php

namespace App\Enums;

/** Editorial state of an article. `scheduled` goes live by itself once its `published_at` has passed. */
enum ArticleStatus: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Published = 'published';
    case Scheduled = 'scheduled';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
