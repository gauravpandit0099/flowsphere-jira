<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/* in app workspace notification model */
class WorkspaceNotification extends Model
{
    protected $fillable = [
        'recipient_id',
        'work_item_id',
        'category',
        'title',
        'message',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    /* target recipient user relation */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    /* linked work item relation */
    public function workItem(): BelongsTo
    {
        return $this->belongsTo(WorkItem::class);
    }

    /* filter unread notifications */
    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }
}
