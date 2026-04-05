<?php

namespace App\Http\Requests\Api\V1\File;

use Illuminate\Foundation\Http\FormRequest;

class UploadFileRequest extends FormRequest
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
        $maxKb = config('storage.max_upload_size_mb', 50) * 1024;
        $allowedMimes = implode(',', config('storage.allowed_mimes', []));

        return [
            'file' => [
                'required',
                'file',
                'max:'.$maxKb,
                'mimetypes:'.$allowedMimes,
            ],
            'metadata' => ['nullable', 'json'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.max' => 'The file must not be larger than '.config('storage.max_upload_size_mb', 50).'MB.',
            'file.mimetypes' => 'The file type is not allowed.',
        ];
    }
}
