<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/* customizable project board column model */
class WorkflowStage extends Model
{
    protected $fillable = [
        'project_id',
        'slug',
        'name',
        'accent_color',
        'position',
        'wip_limit',
        'is_terminal',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'wip_limit' => 'integer',
            'is_terminal' => 'boolean',
        ];
    }

    /* parent project relation */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
