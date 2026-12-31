<?php

namespace App\Http\Requests;

use App\Services\Ai\AiProviders;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FamilyAiRequest extends FormRequest
{
    /** Web form: back to the fields, where the errors are shown. */
    protected $redirect = '/family#ai-key';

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
        return [
            // Older clients only know Anthropic.
            'provider' => ['sometimes', 'string', Rule::in(array_keys(app(AiProviders::class)->all()))],
            'api_key' => ['required', 'string', 'min:20', 'max:500', 'regex:/^[\x21-\x7E]+$/D'],
        ];
    }
}
