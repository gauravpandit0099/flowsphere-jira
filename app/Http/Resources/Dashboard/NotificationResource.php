<?php

namespace App\Http\Resources\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/* transform notification for json response */
class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'work_item_id' => $this->work_item_id,
            'item_code' => $this->workItem?->item_code,
            'category' => $this->category,
            'title' => $this->title,
            'message' => $this->message,
            'is_read' => $this->read_at !== null,
            'time_ago' => $this->created_at?->diffForHumans(),
        ];
    }
}
