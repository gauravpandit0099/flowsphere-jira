<?php

namespace App\Services;

use App\Helpers\ItemKeyHelper;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use App\Models\WorkspaceNotification;
use App\Services\Contracts\DashboardServiceInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/* handles all dashboard queries and mutations */
class DashboardService implements DashboardServiceInterface
{
    /* build scoped dashboard snapshot */
    public function getSnapshot(User $user, array $filters = []): array
    {
        $projectId = ! empty($filters['project_id']) ? (int) $filters['project_id'] : null;
        $stageFilter = ! empty($filters['stage']) && $filters['stage'] !== 'all' ? $filters['stage'] : null;
        $urgencyFilter = ! empty($filters['urgency']) && $filters['urgency'] !== 'all' ? $filters['urgency'] : null;
        $scopeFilter = ($filters['scope'] ?? 'all');
        $search = trim((string) ($filters['q'] ?? ''));

        $projects = Project::ownedBy($user->id)
            ->withCount([
                'workItems as total_items_count',
                'workItems as done_items_count' => fn ($q) => $q->where('stage', 'done'),
                'workItems as open_items_count' => fn ($q) => $q->where('stage', '!=', 'done'),
            ])
            ->orderByDesc('updated_at')
            ->get();

        /* restrict selected project to user ownership */
        if ($projectId && ! $projects->contains('id', $projectId)) {
            $projectId = null;
        }

        $baseQuery = WorkItem::visibleTo($user->id)
            ->when($projectId, fn ($q) => $q->where('project_id', $projectId));

        $allItems = (clone $baseQuery)->get();

        $today = Carbon::today();
        $stageCounts = [
            'all' => $allItems->count(),
            'backlog' => $allItems->where('stage', 'backlog')->count(),
            'todo' => $allItems->where('stage', 'todo')->count(),
            'in_progress' => $allItems->where('stage', 'in_progress')->count(),
            'in_review' => $allItems->where('stage', 'in_review')->count(),
            'done' => $allItems->where('stage', 'done')->count(),
        ];

        $openCount = $allItems->where('stage', '!=', 'done')->count();
        $dueSoonCount = $allItems
            ->where('stage', '!=', 'done')
            ->filter(fn (WorkItem $item) => $item->due_on && $item->due_on->lte($today->copy()->addDays(2)))
            ->count();

        $dueTodayCount = $allItems
            ->where('stage', '!=', 'done')
            ->filter(fn (WorkItem $item) => $item->due_on && $item->due_on->isSameDay($today))
            ->count();

        $completionRate = $allItems->count() > 0
            ? (int) round(($stageCounts['done'] / $allItems->count()) * 100)
            : 0;

        /* build filtered queue query */
        $queueQuery = (clone $baseQuery)
            ->with(['project:id,code,title,accent_color'])
            ->when($scopeFilter === 'assigned', fn ($q) => $q->where('assigned_to_id', $user->id))
            ->when($scopeFilter === 'created', fn ($q) => $q->where('creator_id', $user->id))
            ->when($stageFilter, fn ($q) => $q->where('stage', $stageFilter))
            ->when($urgencyFilter, fn ($q) => $q->where('urgency', $urgencyFilter))
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%'.$search.'%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('title', 'like', $like)
                        ->orWhere('item_code', 'like', $like);
                });
            })
            ->orderByRaw("CASE stage WHEN 'in_progress' THEN 1 WHEN 'in_review' THEN 2 WHEN 'todo' THEN 3 WHEN 'backlog' THEN 4 ELSE 5 END")
            ->orderByRaw('due_on IS NULL, due_on ASC')
            ->orderByDesc('updated_at');

        $queueItems = $queueQuery->limit(50)->get();

        $upcomingItems = (clone $baseQuery)
            ->with(['project:id,code,title,accent_color'])
            ->where('stage', '!=', 'done')
            ->whereNotNull('due_on')
            ->orderBy('due_on')
            ->limit(5)
            ->get();

        /* build seven day completion trend */
        $trend = [];
        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            $day = $today->copy()->subDays($daysAgo);
            $count = $allItems
                ->filter(fn (WorkItem $item) => $item->completed_at && $item->completed_at->isSameDay($day))
                ->count();

            $trend[] = [
                'label' => $day->format('D'),
                'date' => $day->format('M j'),
                'count' => $count,
            ];
        }

        $notifications = WorkspaceNotification::where('recipient_id', $user->id)
            ->with(['workItem:id,item_code,title'])
            ->latest('created_at')
            ->limit(12)
            ->get();

        $unreadCount = WorkspaceNotification::where('recipient_id', $user->id)
            ->unread()
            ->count();

        return [
            'projects' => $projects,
            'active_project_id' => $projectId,
            'kpis' => [
                'open' => $openCount,
                'in_progress' => $stageCounts['in_progress'],
                'due_soon' => $dueSoonCount,
                'due_today' => $dueTodayCount,
                'completed' => $stageCounts['done'],
                'total' => $stageCounts['all'],
                'completion_rate' => $completionRate,
            ],
            'stage_counts' => $stageCounts,
            'queue_items' => $queueItems,
            'upcoming_items' => $upcomingItems,
            'trend' => $trend,
            'notifications' => $notifications,
            'unread_count' => $unreadCount,
        ];
    }

    /* quick search projects and items */
    public function quickSearch(User $user, string $query): array
    {
        $term = trim($query);
        $like = '%'.$term.'%';

        $projects = Project::ownedBy($user->id)
            ->when($term !== '', function ($q) use ($like): void {
                $q->where(function ($sub) use ($like): void {
                    $sub->where('title', 'like', $like)
                        ->orWhere('code', 'like', $like);
                });
            })
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get();

        $items = WorkItem::visibleTo($user->id)
            ->with(['project:id,code,title,accent_color'])
            ->when($term !== '', function ($q) use ($like): void {
                $q->where(function ($sub) use ($like): void {
                    $sub->where('title', 'like', $like)
                        ->orWhere('item_code', 'like', $like);
                });
            })
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get();

        return [
            'projects' => $projects,
            'items' => $items,
        ];
    }

    /* create project inside transaction */
    public function createProject(User $user, array $data): Project
    {
        DB::beginTransaction();

        try {
            $code = ItemKeyHelper::normalizeCode($data['code']);

            $project = Project::create([
                'owner_id' => $user->id,
                'code' => $code,
                'title' => trim($data['title']),
                'description' => isset($data['description']) ? trim($data['description']) : null,
                'board_style' => $data['board_style'] ?? 'scrum',
                'accent_color' => $data['accent_color'] ?? '#132836',
                'next_seq_no' => 1,
            ]);

            $this->notify(
                $user->id,
                null,
                'system',
                "Project {$project->code} created",
                "{$project->title} is ready on your dashboard."
            );

            DB::commit();

            return $project;
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Project create failed.', ['user_id' => $user->id, 'error' => $exception->getMessage()]);

            throw $exception;
        }
    }

    /* create work item safely */
    public function createWorkItem(User $user, array $data): WorkItem
    {
        DB::beginTransaction();

        try {
            /* lock project row for sequence */
            $project = Project::ownedBy($user->id)
                ->where('id', (int) $data['project_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $sequence = $project->next_seq_no;
            $itemCode = ItemKeyHelper::formatItemCode($project->code, $sequence);
            $stage = $data['stage'] ?? 'todo';

            $item = WorkItem::create([
                'project_id' => $project->id,
                'seq_no' => $sequence,
                'item_code' => $itemCode,
                'creator_id' => $user->id,
                'assigned_to_id' => $user->id,
                'kind' => $data['kind'] ?? 'task',
                'stage' => $stage,
                'urgency' => $data['urgency'] ?? 'medium',
                'title' => trim($data['title']),
                'details' => isset($data['details']) ? trim($data['details']) : null,
                'estimate_points' => isset($data['estimate_points']) && $data['estimate_points'] !== ''
                    ? (int) $data['estimate_points']
                    : null,
                'due_on' => $data['due_on'] ?? null,
                'completed_at' => $stage === 'done' ? now() : null,
            ]);

            $project->forceFill(['next_seq_no' => $sequence + 1])->save();

            $this->notify(
                $user->id,
                $item->id,
                'item_created',
                "Created {$item->item_code}",
                $item->title
            );

            DB::commit();

            return $item->load('project:id,code,title,accent_color');
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Work item create failed.', ['user_id' => $user->id, 'error' => $exception->getMessage()]);

            throw $exception;
        }
    }

    /* update work item fields */
    public function updateWorkItem(User $user, int $itemId, array $data): ?WorkItem
    {
        $item = WorkItem::visibleTo($user->id)->where('id', $itemId)->first();

        if (! $item) {
            return null;
        }

        DB::beginTransaction();

        try {
            $oldStage = $item->stage;
            $newStage = $data['stage'] ?? $oldStage;

            $completedAt = $item->completed_at;
            if ($newStage === 'done' && $oldStage !== 'done') {
                $completedAt = now();
            } elseif ($newStage !== 'done') {
                $completedAt = null;
            }

            $item->forceFill([
                'title' => isset($data['title']) ? trim($data['title']) : $item->title,
                'details' => array_key_exists('details', $data) ? trim((string) $data['details']) : $item->details,
                'kind' => $data['kind'] ?? $item->kind,
                'stage' => $newStage,
                'urgency' => $data['urgency'] ?? $item->urgency,
                'estimate_points' => array_key_exists('estimate_points', $data)
                    ? ($data['estimate_points'] !== null && $data['estimate_points'] !== '' ? (int) $data['estimate_points'] : null)
                    : $item->estimate_points,
                'due_on' => array_key_exists('due_on', $data) ? ($data['due_on'] ?: null) : $item->due_on,
                'completed_at' => $completedAt,
            ])->save();

            if ($oldStage !== $newStage) {
                $this->notify(
                    $user->id,
                    $item->id,
                    'stage_changed',
                    "{$item->item_code} moved to ".$this->formatStage($newStage),
                    $item->title
                );
            }

            DB::commit();

            return $item->fresh()->load('project:id,code,title,accent_color');
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Work item update failed.', ['item_id' => $itemId, 'error' => $exception->getMessage()]);

            throw $exception;
        }
    }

    /* change work item stage */
    public function changeStage(User $user, int $itemId, string $stage): ?WorkItem
    {
        return $this->updateWorkItem($user, $itemId, ['stage' => $stage]);
    }

    /* soft delete work item */
    public function deleteWorkItem(User $user, int $itemId): bool
    {
        $item = WorkItem::visibleTo($user->id)->where('id', $itemId)->first();

        if (! $item) {
            return false;
        }

        DB::beginTransaction();

        try {
            $item->delete();
            DB::commit();

            return true;
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Work item delete failed.', ['item_id' => $itemId, 'error' => $exception->getMessage()]);

            throw $exception;
        }
    }

    /* mark single notification read */
    public function markNotificationRead(User $user, int $notificationId): bool
    {
        $notification = WorkspaceNotification::where('recipient_id', $user->id)
            ->where('id', $notificationId)
            ->first();

        if (! $notification) {
            return false;
        }

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        return true;
    }

    /* mark all notifications read */
    public function markAllNotificationsRead(User $user): int
    {
        return WorkspaceNotification::where('recipient_id', $user->id)
            ->unread()
            ->update(['read_at' => now()]);
    }

    /* create in app notification */
    private function notify(int $recipientId, ?int $itemId, string $category, string $title, ?string $message): void
    {
        WorkspaceNotification::create([
            'recipient_id' => $recipientId,
            'work_item_id' => $itemId,
            'category' => $category,
            'title' => $title,
            'message' => $message ? mb_substr($message, 0, 250) : null,
        ]);
    }

    /* format stage label text */
    private function formatStage(string $stage): string
    {
        return match ($stage) {
            'in_progress' => 'In Progress',
            'in_review' => 'In Review',
            'todo' => 'To Do',
            'backlog' => 'Backlog',
            'done' => 'Done',
            default => ucfirst($stage),
        };
    }
}
