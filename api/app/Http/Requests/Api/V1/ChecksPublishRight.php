<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ArticleStatus;
use App\Models\Article;
use Closure;
use Illuminate\Validation\Rule;

/** Writers may save drafts and send work to review; going live (published, scheduled) needs `articles.publish`. */
trait ChecksPublishRight
{
    /** @return list<mixed> */
    protected function statusRules(): array
    {
        return [
            'sometimes',
            Rule::enum(ArticleStatus::class),
            function (string $attribute, mixed $value, Closure $fail): void {
                $live = in_array($value, [ArticleStatus::Published->value, ArticleStatus::Scheduled->value], true);

                if ($live && ! $this->user()?->can('publish', Article::class)) {
                    $fail('You may not publish articles.');
                }
            },
        ];
    }
}
