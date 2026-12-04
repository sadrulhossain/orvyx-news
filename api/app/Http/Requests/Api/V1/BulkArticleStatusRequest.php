<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ArticleStatus;
use App\Models\Article;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkArticleStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', new Article) ?? false;
    }

    /**
     * `scheduled` needs a time, so it is not offered here; schedule from the editor.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'distinct', Rule::exists('articles', 'id')],
            'status' => [
                'required',
                Rule::in([ArticleStatus::Draft->value, ArticleStatus::InReview->value, ArticleStatus::Published->value]),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === ArticleStatus::Published->value && ! $this->user()?->can('publish', Article::class)) {
                        $fail('You may not publish articles.');
                    }
                },
            ],
        ];
    }
}
