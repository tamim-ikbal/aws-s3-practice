<?php

namespace App\Http\Requests\ShareLinks;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DeleteShareLinkRequest extends FormRequest
{
    /**
     * Determine if the user owns the share link being deleted.
     */
    public function authorize(): bool
    {
        return $this->user()->can('delete', $this->route('shareLink'));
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
