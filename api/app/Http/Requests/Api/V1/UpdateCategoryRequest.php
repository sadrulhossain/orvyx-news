<?php

namespace App\Http\Requests\Api\V1;

use App\Support\Bilingual;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('category')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...Bilingual::rules([
                'name' => ['sometimes', 'required', 'string', 'max:100'],
            ]),
            'slug' => [
                'sometimes', 'required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('categories', 'slug')->ignore($this->route('category')),
            ],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'parent_id' => [
                'sometimes', 'nullable', 'integer', Rule::exists('categories', 'id'),
                // A category cannot sit under itself or under one of its own descendants.
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value !== null && in_array((int) $value, $this->route('category')->selfAndDescendantIds(), true)) {
                        $fail('A category cannot be moved under itself.');
                    }
                },
            ],
        ];
    }
}
