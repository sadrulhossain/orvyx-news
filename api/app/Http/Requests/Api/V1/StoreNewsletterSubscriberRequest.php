<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

/** Public newsletter signup. `website` is the honeypot. */
class StoreNewsletterSubscriberRequest extends FormRequest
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
            'email' => ['required', 'email:rfc', 'max:150'],
            'locale' => ['nullable', 'string', 'in:'.implode(',', config('locales.supported'))],
        ] + $this->captchaRules();
    }
}
