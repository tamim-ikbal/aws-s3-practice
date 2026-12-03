<?php

namespace App\Http\Requests\ShareLinks;

use App\Enums\FileStatus;
use App\Enums\ShareLinkDuration;
use App\Models\File;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreShareLinkRequest extends FormRequest
{
    /**
     * Determine if the user owns the file being shared.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('file'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'duration' => ['required', Rule::enum(ShareLinkDuration::class)],
        ];
    }

    /**
     * Only files that finished uploading can be shared.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $file = $this->route('file');

                if (! $file instanceof File || $file->status !== FileStatus::Uploaded) {
                    $validator->errors()->add('duration', __('This file has not finished uploading yet.'));
                }
            },
        ];
    }

    /**
     * The chosen expiry duration.
     */
    public function duration(): ShareLinkDuration
    {
        return $this->enum('duration', ShareLinkDuration::class);
    }
}
