<?php

namespace App\Http\Requests\ShareLinks;

use App\Enums\ShareLinkDuration;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShareLinkRequest extends FormRequest
{
    /**
     * Determine if the user owns the share link being extended.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('shareLink'));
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
     * The chosen extension duration.
     */
    public function duration(): ShareLinkDuration
    {
        return $this->enum('duration', ShareLinkDuration::class);
    }
}
