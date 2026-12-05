<?php

namespace App\Http\Requests\Api\V1;

use App\Services\Captcha;
use Illuminate\Validation\Validator;

/**
 * Captcha check for public forms. The captcha is consumed on every attempt (right or wrong, other fields valid or not),
 * so one challenge cannot be brute-forced across retries.
 */
trait ChecksCaptcha
{
    /** @return array<string, mixed> */
    protected function captchaRules(): array
    {
        return [
            'captcha_id' => ['required', 'string', 'max:64'],
            'captcha_answer' => ['required', 'integer'],
            'website' => ['prohibited'],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $id = $this->input('captcha_id');
            $answer = $this->input('captcha_answer');

            if (! is_string($id) || ! is_numeric($answer)) {
                return; // the field rules already report these
            }

            if (! app(Captcha::class)->check($id, (int) $answer)) {
                $validator->errors()->add('captcha_answer', 'The captcha answer is wrong or expired.');
            }
        }];
    }
}
