<?php

namespace App\Http\Resources\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/* transform project for json response */
class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $total = (int) ($this->total_items_count ?? 0);
        $done = (int) ($this->done_items_count ?? 0);

        return [
            'id' => $this->id,
            'code' => $this->code,
            'title' => $this->title,
            'description' => $this->description,
            'board_style' => $this->board_style,
            'accent_color' => $this->accent_color,
            'total_items' => $total,
            'open_items' => (int) ($this->open_items_count ?? max($total - $done, 0)),
            'done_items' => $done,
            'progress' => $total > 0 ? (int) round(($done / $total) * 100) : 0,
            'updated_at' => $this->updated_at?->diffForHumans(),
        ];
    }
}
