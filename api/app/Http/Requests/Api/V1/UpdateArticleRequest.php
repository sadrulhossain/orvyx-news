<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ArticleStatus;
use App\Support\Bilingual;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateArticleRequest extends FormRequest
{
    use ChecksPublishRight;

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('article')) ?? false;
    }

    /**
     * `image` is not editable here (it has its own endpoint). `tag_ids` replaces the article's tags.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...Bilingual::rules([
                'title' => ['sometimes', 'required', 'string', 'max:255'],
                'summary' => ['sometimes', 'nullable', 'string', 'max:1000'],
                'body' => ['sometimes', 'nullable', 'string', 'max:300000'],
                'image_caption' => ['sometimes', 'nullable', 'string', 'max:255'],
                'seo_title' => ['sometimes', 'nullable', 'string', 'max:70'],
                'seo_description' => ['sometimes', 'nullable', 'string', 'max:320'],
            ]),
            'slug' => [
                'sometimes', 'required', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('articles', 'slug')->ignore($this->route('article')),
            ],
            'category_id' => ['sometimes', 'nullable', 'integer', Rule::exists('categories', 'id')],
            'author_id' => ['sometimes', 'nullable', 'integer', Rule::exists('authors', 'id')],
            'status' => $this->statusRules(),
            'published_at' => ['sometimes', 'nullable', 'date', Rule::requiredIf(fn () => $this->input('status') === ArticleStatus::Scheduled->value)],
            'is_featured' => ['sometimes', 'boolean'],
            'is_breaking' => ['sometimes', 'boolean'],
            'tag_ids' => ['sometimes', 'array', 'max:20'],
            'tag_ids.*' => ['integer', 'distinct', Rule::exists('tags', 'id')],
        ];
    }
}
