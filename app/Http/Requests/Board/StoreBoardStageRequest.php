<?php

namespace App\Http\Requests\Board;

use Illuminate\Foundation\Http\FormRequest;

/* validate new workflow column payload */
class StoreBoardStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'accent_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'wip_limit' => ['nullable', 'integer', 'min:1', 'max:500'],
            'is_terminal' => ['nullable', 'boolean'],
        ];
    }
}
