<?php

namespace App\Http\Requests\Board;

use Illuminate\Foundation\Http\FormRequest;

/* validate board card move payload */
class MoveBoardCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'item_id' => ['required', 'integer', 'exists:work_items,id'],
            'target_stage' => ['required', 'string', 'max:40'],
            'ordered_ids' => ['nullable', 'array'],
            'ordered_ids.*' => ['integer'],
        ];
    }
}
