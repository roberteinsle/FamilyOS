<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/** Reading a recipe from a link (optionally with the text shared next to it), a text or a photo. */
class RecipeImportRequest extends FormRequest
{
    public const MAX_TEXT = 20000;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Apps share a link with text around it ("Look at this: https://…").
        if (is_string($this->input('url'))) {
            $url = trim($this->input('url'));
            if (preg_match('~https?://\S+~i', $url, $match)) {
                $url = $match[0];
            } elseif (preg_match('~^[a-z0-9-]+(\.[a-z0-9-]+)+(/\S*)?$~i', $url)) {
                $url = 'https://'.$url;
            }
            $this->merge(['url' => $url]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'nullable', 'uuid'],
            // Sent by apps that can show the question about the AI provider (AiConsentService).
            'can_ask_ai_consent' => ['sometimes', 'boolean'],
            'url' => ['nullable', 'required_without_all:text,image', 'prohibits:image', 'string', 'max:2048', 'url:http,https'],
            'text' => ['nullable', 'prohibits:image', 'string', 'max:'.self::MAX_TEXT],
            'image' => ['nullable', 'prohibits:url,text', ...array_slice(TaskImageRequest::imageRules(), 1)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['url.required_without_all' => __('Enter a link, a text or a photo.')];
    }

    /** @return array{id?: string|null, url?: string|null, text?: string|null} */
    public function importData(): array
    {
        /** @var array{id?: string|null, url?: string|null, text?: string|null} $data */
        $data = $this->safe()->only(['id', 'url', 'text']);

        return $data;
    }

    public function photo(): ?UploadedFile
    {
        $photo = $this->file('image');

        return $photo instanceof UploadedFile ? $photo : null;
    }
}
