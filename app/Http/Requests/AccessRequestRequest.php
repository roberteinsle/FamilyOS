<?php

namespace App\Http\Requests;

use App\Rules\PlainName;

/** The form "Request an invitation", for the web and the API alike. */
class AccessRequestRequest extends EmailRequest
{
    public const MESSAGE_MAX = 1000;

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $phone = $this->input('phone');
        if (is_string($phone)) {
            // "+49 (0)171 / 123-456" → "+49171123456"
            $phone = preg_replace('/^(\s*(?:\+|00)[\d\s]*)\(0\)/', '$1', $phone) ?? $phone;
            $phone = preg_replace('~[\s()/.\-]+~u', '', $phone) ?? $phone;
            $this->merge(['phone' => $phone === '' ? null : $phone]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'first_name' => ['required', 'string', 'max:50', new PlainName],
            'last_name' => ['required', 'string', 'max:50', new PlainName],
            'phone' => ['nullable', 'string', 'regex:/\A\+?[0-9]{5,20}\z/'],
            'message' => ['required', 'string', 'max:'.self::MESSAGE_MAX],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'first_name.required' => __('Please enter your first name.'),
            'last_name.required' => __('Please enter your last name.'),
            'message.required' => __('Please write a short sentence.'),
            'phone.regex' => __('Please enter the phone number with digits only, for example +49 171 1234567.'),
        ];
    }

    /** A field people do not see; only bots fill it in. */
    public function isSpam(): bool
    {
        return filled($this->input('website'));
    }

    /** @return array{first_name: string, last_name: string, email: string, phone: ?string, message: string} */
    public function details(): array
    {
        return [
            'first_name' => (string) $this->validated('first_name'),
            'last_name' => (string) $this->validated('last_name'),
            'email' => $this->email(),
            'phone' => $this->validated('phone'),
            'message' => (string) $this->validated('message'),
        ];
    }
}
