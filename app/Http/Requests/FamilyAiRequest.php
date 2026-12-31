<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FamilyAiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // Printable characters only: the key goes into a request header.
        return ['api_key' => ['required', 'string', 'min:20', 'max:500', 'regex:/^[\x21-\x7E]+$/D']];
    }
}
