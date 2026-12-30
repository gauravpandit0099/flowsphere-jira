<?php

namespace App\Services\Contracts;

use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use App\Models\WorkflowStage;

/* board business logic contract */
interface BoardServiceInterface
{
    /* seed default columns for project */
    public function ensureDefaultStages(Project $project): void;

    /* load filtered board payload */
    public function getBoardData(User $user, ?int $projectId = null, array $filters = []): array;

    /* move card across columns and order */
    public function moveCard(User $user, int $itemId, string $targetSlug, array $orderedIds = []): ?WorkItem;

    /* create custom workflow column */
    public function createStage(User $user, int $projectId, array $data): ?WorkflowStage;

    /* update existing workflow column */
    public function updateStage(User $user, int $stageId, array $data): ?WorkflowStage;

    /* delete empty workflow column */
    public function deleteStage(User $user, int $stageId): array;
}
