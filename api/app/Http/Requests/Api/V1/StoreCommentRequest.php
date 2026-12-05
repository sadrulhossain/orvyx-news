<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

/** Public comment form. `website` is the honeypot. */
class StoreCommentRequest extends FormRequest
{
    use ChecksCaptcha;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'body' => ['required', 'string', 'min:2', 'max:2000'],
        ] + $this->captchaRules();
    }
}
