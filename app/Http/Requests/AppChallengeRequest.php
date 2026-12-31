<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** A native app asks for a sign-in link: SHA-256 (hex) of the secret it keeps. */
class AppChallengeRequest extends FormRequest
{
    public const RULE = ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'];

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['code_challenge' => self::RULE];
    }

    public function challenge(): string
    {
        return (string) $this->validated('code_challenge');
    }
}
