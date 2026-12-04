<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Support\Bilingual;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreArticleRequest extends FormRequest
{
    use ChecksPublishRight;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Article::class) ?? false;
    }

    /**
     * `body` is rich-text HTML; the model sanitises it on write. A `published` article without `published_at` goes live
     * now; with a future `published_at` it is stored as `scheduled`.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...Bilingual::rules([
                'title' => ['required', 'string', 'max:255'],
                'summary' => ['nullable', 'string', 'max:1000'],
                'body' => ['nullable', 'string', 'max:300000'],
                'image_caption' => ['nullable', 'string', 'max:255'],
                'seo_title' => ['nullable', 'string', 'max:70'],
                'seo_description' => ['nullable', 'string', 'max:320'],
            ]),
            'slug' => ['required', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('articles', 'slug')],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'author_id' => ['nullable', 'integer', Rule::exists('authors', 'id')],
            'status' => $this->statusRules(),
            'published_at' => ['nullable', 'date', Rule::requiredIf(fn () => $this->input('status') === ArticleStatus::Scheduled->value)],
            'is_featured' => ['sometimes', 'boolean'],
            'is_breaking' => ['sometimes', 'boolean'],
            'tag_ids' => ['sometimes', 'array', 'max:20'],
            'tag_ids.*' => ['integer', 'distinct', Rule::exists('tags', 'id')],
        ];
    }
}
