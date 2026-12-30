<?php

namespace App\Http\Requests\Dashboard;

use App\Models\WorkItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/* validate new work item payload */
class StoreWorkItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'title' => ['required', 'string', 'min:2', 'max:180'],
            'details' => ['nullable', 'string', 'max:2000'],
            'kind' => ['nullable', Rule::in(WorkItem::KINDS)],
            'stage' => ['nullable', Rule::in(WorkItem::STAGES)],
            'urgency' => ['nullable', Rule::in(WorkItem::URGENCIES)],
            'estimate_points' => ['nullable', 'integer', 'min:1', 'max:100'],
            'due_on' => ['nullable', 'date'],
        ];
    }
}
