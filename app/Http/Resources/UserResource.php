<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/* user api response transformer */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'job_title' => $this->job_title,
            'initials' => $this->initials,
            'avatar_url' => $this->avatar_url,
            'avatar_color' => $this->avatar_color,
            'account_status' => $this->account_status,
            'notify_by_email' => $this->notify_by_email,
            'timezone' => $this->timezone,
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
