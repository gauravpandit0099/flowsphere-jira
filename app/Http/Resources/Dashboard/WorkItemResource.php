<?php

namespace App\Http\Resources\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/* transform work item for json */
class WorkItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'project_code' => $this->project?->code,
            'project_title' => $this->project?->title,
            'project_color' => $this->project?->accent_color ?? '#132836',
            'item_code' => $this->item_code,
            'kind' => $this->kind,
            'stage' => $this->stage,
            'urgency' => $this->urgency,
            'title' => $this->title,
            'details' => $this->details,
            'estimate_points' => $this->estimate_points,
            'due_on' => $this->due_on?->format('Y-m-d'),
            'due_label' => $this->due_on?->format('M j'),
            'is_overdue' => $this->due_on !== null && $this->stage !== 'done' && $this->due_on->isPast() && ! $this->due_on->isToday(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->diffForHumans(),
        ];
    }
}
