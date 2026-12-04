<?php

namespace App\Http\Requests\Api\V1;

use App\Support\Bilingual;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAuthorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('author')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...Bilingual::rules([
                'name' => ['sometimes', 'required', 'string', 'max:120'],
                'title' => ['sometimes', 'nullable', 'string', 'max:120'],
                'bio' => ['sometimes', 'nullable', 'string', 'max:2000'],
            ]),
            'slug' => [
                'sometimes', 'required', 'string', 'max:140', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('authors', 'slug')->ignore($this->route('author')),
            ],
            'user_id' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id'), Rule::unique('authors', 'user_id')->ignore($this->route('author'))],
        ];
    }
}
