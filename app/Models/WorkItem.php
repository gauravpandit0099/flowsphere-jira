<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/* trackable work item model */
class WorkItem extends Model
{
    use SoftDeletes;

    public const STAGES = ['backlog', 'todo', 'in_progress', 'in_review', 'done'];
    public const URGENCIES = ['lowest', 'low', 'medium', 'high', 'highest'];
    public const KINDS = ['task', 'story', 'bug', 'epic'];

    protected $fillable = [
        'project_id',
        'seq_no',
        'item_code',
        'creator_id',
        'assigned_to_id',
        'kind',
        'stage',
        'urgency',
        'title',
        'details',
        'estimate_points',
        'due_on',
        'completed_at',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'seq_no' => 'integer',
            'estimate_points' => 'integer',
            'due_on' => 'date',
            'completed_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    /* parent project relation */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /* item creator relation */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /* item assignee relation */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    /* scope items visible to user */
    public function scopeVisibleTo($query, int $userId)
    {
        return $query->where(function ($sub) use ($userId): void {
            $sub->where('creator_id', $userId)
                ->orWhere('assigned_to_id', $userId);
        });
    }
}
