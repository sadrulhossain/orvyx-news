<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Author;
use App\Support\Bilingual;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAuthorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Author::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...Bilingual::rules([
                'name' => ['required', 'string', 'max:120'],
                'title' => ['nullable', 'string', 'max:120'],
                'bio' => ['nullable', 'string', 'max:2000'],
            ]),
            'slug' => ['required', 'string', 'max:140', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('authors', 'slug')],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id'), Rule::unique('authors', 'user_id')],
        ];
    }
}
