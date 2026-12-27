<?php

namespace App\Http\Requests;

use App\Rules\PlainName;
use Illuminate\Foundation\Http\FormRequest;

class FamilyRequest extends FormRequest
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
        return [
            'family_name' => ['required', 'string', 'max:100', new PlainName],
            'name' => ['required', 'string', 'max:50', new PlainName],
        ];
    }
}
