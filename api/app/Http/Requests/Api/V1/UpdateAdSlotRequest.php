<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAdSlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('ad_slot')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'image_url' => ['sometimes', 'nullable', 'url:https', 'max:500'],
            'link_url' => ['sometimes', 'nullable', 'url:https,http', 'max:500'],
            'alt' => ['sometimes', 'nullable', 'string', 'max:150'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
