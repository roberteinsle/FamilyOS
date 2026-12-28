<?php

namespace App\Http\Requests;

use App\Support\Email;
use Illuminate\Foundation\Http\FormRequest;

class InvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Email::normalize($this->input('email'))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            // Needed for children only; InvitationService checks it.
            'parental_consent' => ['sometimes', 'boolean'],
        ];
    }
}
