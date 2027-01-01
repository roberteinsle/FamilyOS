<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Uploading one photo to a task (multipart field "image"). */
class TaskImageRequest extends FormRequest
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
            'id' => ['sometimes', 'nullable', 'uuid'],
            'image' => self::imageRules(),
        ];
    }

    /**
     * Names for error messages, because people see them next to the form.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['image' => __('photo')];
    }

    /**
     * Shared with the plain task form (images[]). The content is checked again when
     * the photo is decoded (ImageSanitizer); these rules only keep junk out early.
     *
     * @return list<string>
     */
    public static function imageRules(): array
    {
        return ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:'.(int) config('familyos.task_images.max_upload_kb')];
    }
}
