<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use App\Models\WorkflowStage;
use App\Models\WorkspaceNotification;
use App\Services\Contracts\BoardServiceInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/* handles board columns and drag drop */
class BoardService implements BoardServiceInterface
{
    private const DEFAULT_STAGES = [
        ['slug' => 'todo', 'name' => 'To Do', 'accent_color' => '#64748b', 'position' => 1, 'is_terminal' => false],
        ['slug' => 'in_progress', 'name' => 'In Progress', 'accent_color' => '#1b4f72', 'position' => 2, 'is_terminal' => false],
        ['slug' => 'in_review', 'name' => 'In Review', 'accent_color' => '#b45309', 'position' => 3, 'is_terminal' => false],
        ['slug' => 'done', 'name' => 'Done', 'accent_color' => '#0f766e', 'position' => 4, 'is_terminal' => true],
    ];

    /* seed default columns if missing */
    public function ensureDefaultStages(Project $project): void
    {
        if ($project->workflowStages()->exists()) {
            return;
        }

        foreach (self::DEFAULT_STAGES as $stage) {
            WorkflowStage::create([
                'project_id' => $project->id,
                'slug' => $stage['slug'],
                'name' => $stage['name'],
                'accent_color' => $stage['accent_color'],
                'position' => $stage['position'],
                'wip_limit' => null,
                'is_terminal' => $stage['is_terminal'],
            ]);
        }
    }

    /* build scoped board payload */
    public function getBoardData(User $user, ?int $projectId = null, array $filters = []): array
    {
        $projects = Project::ownedBy($user->id)
            ->orderByDesc('updated_at')
            ->get();

        $activeProject = $projectId
            ? $projects->firstWhere('id', $projectId)
            : $projects->first();

        if (! $activeProject) {
            return [
                'projects' => $projects,
                'active_project' => null,
                'stages' => collect(),
                'items' => collect(),
            ];
        }

        $this->ensureDefaultStages($activeProject);

        $stages = $activeProject->workflowStages()->get();
        $kind = ! empty($filters['kind']) && $filters['kind'] !== 'all' ? $filters['kind'] : null;
        $urgency = ! empty($filters['urgency']) && $filters['urgency'] !== 'all' ? $filters['urgency'] : null;
        $search = trim((string) ($filters['q'] ?? ''));

        $items = WorkItem::visibleTo($user->id)
            ->with(['project:id,code,title,accent_color'])
            ->where('project_id', $activeProject->id)
            ->when($kind, fn ($q) => $q->where('kind', $kind))
            ->when($urgency, fn ($q) => $q->where('urgency', $urgency))
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%'.$search.'%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('title', 'like', $like)
                        ->orWhere('item_code', 'like', $like);
                });
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return [
            'projects' => $projects,
            'active_project' => $activeProject,
            'stages' => $stages,
            'items' => $items,
        ];
    }

    /* persist card drag move transactionally */
    public function moveCard(User $user, int $itemId, string $targetSlug, array $orderedIds = []): ?WorkItem
    {
        $item = WorkItem::visibleTo($user->id)->where('id', $itemId)->first();

        if (! $item) {
            return null;
        }

        $project = Project::ownedBy($user->id)->where('id', $item->project_id)->first();
        if (! $project) {
            return null;
        }

        $this->ensureDefaultStages($project);
        $targetStage = $project->workflowStages()->where('slug', $targetSlug)->first();

        if (! $targetStage) {
            return null;
        }

        DB::beginTransaction();

        try {
            $oldSlug = $item->stage;

            $completedAt = $item->completed_at;
            if ($targetStage->is_terminal && ! $completedAt) {
                $completedAt = now();
            } elseif (! $targetStage->is_terminal) {
                $completedAt = null;
            }

            $item->forceFill([
                'stage' => $targetStage->slug,
                'completed_at' => $completedAt,
            ])->save();

            /* persist vertical order inside column */
            if (! empty($orderedIds)) {
                $position = 0;
                foreach ($orderedIds as $id) {
                    WorkItem::visibleTo($user->id)
                        ->where('project_id', $project->id)
                        ->where('id', (int) $id)
                        ->update(['sort_order' => $position]);
                    $position++;
                }
            }

            if ($oldSlug !== $targetStage->slug) {
                WorkspaceNotification::create([
                    'recipient_id' => $user->id,
                    'work_item_id' => $item->id,
                    'category' => 'stage_changed',
                    'title' => "{$item->item_code} moved to {$targetStage->name}",
                    'message' => $item->title,
                ]);
            }

            DB::commit();

            return $item->fresh()->load('project:id,code,title,accent_color');
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Board card move failed.', ['item_id' => $itemId, 'error' => $exception->getMessage()]);

            throw $exception;
        }
    }

    /* add custom column to project */
    public function createStage(User $user, int $projectId, array $data): ?WorkflowStage
    {
        $project = Project::ownedBy($user->id)->where('id', $projectId)->first();
        if (! $project) {
            return null;
        }

        $this->ensureDefaultStages($project);

        DB::beginTransaction();

        try {
            $baseSlug = Str::slug($data['name'], '_') ?: 'stage';
            $slug = Str::limit($baseSlug, 32, '');
            $suffix = 1;

            while ($project->workflowStages()->where('slug', $slug)->exists()) {
                $slug = Str::limit($baseSlug, 28, '').'_'.$suffix;
                $suffix++;
            }

            $maxPos = (int) $project->workflowStages()->max('position');

            $stage = WorkflowStage::create([
                'project_id' => $project->id,
                'slug' => $slug,
                'name' => trim($data['name']),
                'accent_color' => $data['accent_color'] ?? '#475569',
                'position' => $maxPos + 1,
                'wip_limit' => isset($data['wip_limit']) && $data['wip_limit'] !== '' ? (int) $data['wip_limit'] : null,
                'is_terminal' => (bool) ($data['is_terminal'] ?? false),
            ]);

            DB::commit();

            return $stage;
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Stage create failed.', ['project_id' => $projectId, 'error' => $exception->getMessage()]);

            throw $exception;
        }
    }

    /* update column name, color, wip */
    public function updateStage(User $user, int $stageId, array $data): ?WorkflowStage
    {
        $stage = WorkflowStage::where('id', $stageId)
            ->whereHas('project', fn ($q) => $q->ownedBy($user->id))
            ->first();

        if (! $stage) {
            return null;
        }

        DB::beginTransaction();

        try {
            $stage->forceFill([
                'name' => isset($data['name']) ? trim($data['name']) : $stage->name,
                'accent_color' => $data['accent_color'] ?? $stage->accent_color,
                'wip_limit' => array_key_exists('wip_limit', $data)
                    ? ($data['wip_limit'] !== null && $data['wip_limit'] !== '' ? (int) $data['wip_limit'] : null)
                    : $stage->wip_limit,
                'is_terminal' => array_key_exists('is_terminal', $data)
                    ? (bool) $data['is_terminal']
                    : $stage->is_terminal,
            ])->save();

            DB::commit();

            return $stage->fresh();
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Stage update failed.', ['stage_id' => $stageId, 'error' => $exception->getMessage()]);

            throw $exception;
        }
    }

    /* delete column when completely empty */
    public function deleteStage(User $user, int $stageId): array
    {
        $stage = WorkflowStage::where('id', $stageId)
            ->whereHas('project', fn ($q) => $q->ownedBy($user->id))
            ->first();

        if (! $stage) {
            return ['ok' => false, 'status' => 404, 'message' => 'Column not found.'];
        }

        $totalStages = WorkflowStage::where('project_id', $stage->project_id)->count();
        if ($totalStages <= 1) {
            return ['ok' => false, 'status' => 422, 'message' => 'A board must keep at least one column.'];
        }

        $itemCount = WorkItem::where('project_id', $stage->project_id)
            ->where('stage', $stage->slug)
            ->count();

        if ($itemCount > 0) {
            return ['ok' => false, 'status' => 422, 'message' => 'Move all cards out of this column before deleting it.'];
        }

        DB::beginTransaction();

        try {
            $stage->delete();
            DB::commit();

            return ['ok' => true, 'status' => 200, 'message' => 'Column deleted.'];
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Stage delete failed.', ['stage_id' => $stageId, 'error' => $exception->getMessage()]);

            throw $exception;
        }
    }
}
