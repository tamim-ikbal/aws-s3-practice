<?php

namespace App\Http\Requests\Files;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreFileUploadRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'size' => ['required', 'integer', 'min:1', 'max:'.config('filesystems.uploads.max_size_mb') * 1024 * 1024],
            'mime_type' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'size.max' => __('The file may not be larger than :max MB.', ['max' => config('filesystems.uploads.max_size_mb')]),
        ];
    }

    /**
     * The original name of the file being uploaded.
     */
    public function fileName(): string
    {
        return $this->string('name')->toString();
    }

    /**
     * The MIME type the browser reported, if any.
     */
    public function mimeType(): ?string
    {
        return $this->filled('mime_type') ? $this->string('mime_type')->toString() : null;
    }
}
