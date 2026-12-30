<?php

namespace App\Http\Requests\Dashboard;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/* validate new project payload */
class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge([
                'code' => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $this->input('code'))),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:2', 'max:120'],
            'code' => ['required', 'string', 'alpha_num', 'min:2', 'max:8', 'unique:projects,code'],
            'description' => ['nullable', 'string', 'max:500'],
            'board_style' => ['nullable', Rule::in(['scrum', 'kanban'])],
            'accent_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.unique' => 'This project key is already in use.',
            'code.alpha_num' => 'Project key may only contain letters and numbers.',
        ];
    }
}
