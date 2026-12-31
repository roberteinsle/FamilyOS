<?php

namespace App\Http\Requests;

class AppMagicLinkRequest extends EmailRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...parent::rules(), 'code_challenge' => AppChallengeRequest::RULE];
    }

    public function challenge(): string
    {
        return (string) $this->validated('code_challenge');
    }
}
