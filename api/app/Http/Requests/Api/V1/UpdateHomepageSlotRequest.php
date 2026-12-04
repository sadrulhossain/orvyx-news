<?php

namespace App\Http\Requests\Api\V1;

use App\Models\HomepageSlot;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHomepageSlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        abort_unless(isset(HomepageSlot::SLOTS[$this->route('slot')]), 404);

        return $this->user()?->can('update', HomepageSlot::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $max = HomepageSlot::SLOTS[$this->route('slot')][1] ?? 0;

        return [
            'article_ids' => ['present', 'array', 'max:'.$max],
            'article_ids.*' => ['integer', 'distinct', Rule::exists('articles', 'id')],
        ];
    }
}
