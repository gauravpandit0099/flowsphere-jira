<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/* user owned workspace project model */
class Project extends Model
{
    protected $fillable = [
        'owner_id',
        'code',
        'title',
        'description',
        'board_style',
        'accent_color',
        'next_seq_no',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'next_seq_no' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    /* project owner user relation */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /* project work items relation */
    public function workItems(): HasMany
    {
        return $this->hasMany(WorkItem::class);
    }

    /* project workflow stages relation */
    public function workflowStages(): HasMany
    {
        return $this->hasMany(WorkflowStage::class)->orderBy('position');
    }

    /* filter projects owned by user */
    public function scopeOwnedBy($query, int $userId)
    {
        return $query->where('owner_id', $userId)->whereNull('archived_at');
    }
}
