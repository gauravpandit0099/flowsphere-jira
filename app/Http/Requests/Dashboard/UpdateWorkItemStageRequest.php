<?php

namespace App\Http\Requests\Dashboard;

use App\Models\WorkItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/* validate stage change payload */
class UpdateWorkItemStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'stage' => ['required', Rule::in(WorkItem::STAGES)],
        ];
    }
}
