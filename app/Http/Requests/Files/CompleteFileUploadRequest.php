<?php

namespace App\Http\Requests\Files;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CompleteFileUploadRequest extends FormRequest
{
    /**
     * Determine if the user owns the file being confirmed.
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
        return [];
    }
}
