<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Uploading a profile picture (multipart field "image"); rights are checked in MemberAvatarService. */
class MemberAvatarRequest extends FormRequest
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
        return ['image' => TaskImageRequest::imageRules()];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.required' => __('Choose a photo (JPEG, PNG or WebP).'),
            'image.mimetypes' => __('Choose a photo (JPEG, PNG or WebP).'),
            'image.max' => __('This photo is too large.'),
            'image.uploaded' => __('This photo is too large.'),
        ];
    }
}
