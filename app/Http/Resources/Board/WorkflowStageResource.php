<?php

namespace App\Http\Resources\Board;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/* transform workflow stage for json */
class WorkflowStageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'slug' => $this->slug,
            'name' => $this->name,
            'accent_color' => $this->accent_color,
            'position' => $this->position,
            'wip_limit' => $this->wip_limit,
            'is_terminal' => $this->is_terminal,
        ];
    }
}
