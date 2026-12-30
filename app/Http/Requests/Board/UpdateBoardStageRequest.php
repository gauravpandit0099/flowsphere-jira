<?php

namespace App\Http\Requests\Board;

use Illuminate\Foundation\Http\FormRequest;

/* validate workflow column update payload */
class UpdateBoardStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:60'],
            'accent_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'wip_limit' => ['nullable', 'integer', 'min:1', 'max:500'],
            'is_terminal' => ['nullable', 'boolean'],
        ];
    }
}
