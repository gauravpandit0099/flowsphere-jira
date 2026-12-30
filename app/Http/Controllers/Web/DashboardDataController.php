<?php

namespace App\Http\Controllers\Web;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\StoreProjectRequest;
use App\Http\Requests\Dashboard\StoreWorkItemRequest;
use App\Http\Requests\Dashboard\UpdateWorkItemRequest;
use App\Http\Requests\Dashboard\UpdateWorkItemStageRequest;
use App\Http\Resources\Dashboard\NotificationResource;
use App\Http\Resources\Dashboard\ProjectResource;
use App\Http\Resources\Dashboard\WorkItemResource;
use App\Services\Contracts\DashboardServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/* json endpoints for dynamic dashboard */
class DashboardDataController extends Controller
{
    public function __construct(
        private readonly DashboardServiceInterface $dashboardService
    ) {}

    /* return filtered dashboard snapshot */
    public function snapshot(Request $request): JsonResponse
    {
        $snapshot = $this->dashboardService->getSnapshot(
            $request->user(),
            $request->only(['project_id', 'stage', 'urgency', 'scope', 'q'])
        );

        return ResponseHelper::success(
            $this->formatSnapshot($snapshot),
            'Dashboard data loaded.'
        );
    }

    /* run live command palette search */
    public function search(Request $request): JsonResponse
    {
        $result = $this->dashboardService->quickSearch(
            $request->user(),
            (string) $request->query('q', '')
        );

        return ResponseHelper::success([
            'projects' => ProjectResource::collection($result['projects'])->resolve(),
            'items' => WorkItemResource::collection($result['items'])->resolve(),
        ], 'Search results loaded.');
    }

    /* create project from dashboard modal */
    public function storeProject(StoreProjectRequest $request): JsonResponse
    {
        try {
            $project = $this->dashboardService->createProject(
                $request->user(),
                $request->validated()
            );

            return ResponseHelper::success(
                new ProjectResource($project),
                "Project {$project->code} created.",
                Response::HTTP_CREATED
            );
        } catch (Throwable) {
            return ResponseHelper::error(
                'Could not create project right now.',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /* create work item from dashboard */
    public function storeWorkItem(StoreWorkItemRequest $request): JsonResponse
    {
        try {
            $item = $this->dashboardService->createWorkItem(
                $request->user(),
                $request->validated()
            );

            return ResponseHelper::success(
                new WorkItemResource($item),
                "Created {$item->item_code}.",
                Response::HTTP_CREATED
            );
        } catch (Throwable) {
            return ResponseHelper::error(
                'Could not create work item right now.',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /* update work item from drawer */
    public function updateWorkItem(UpdateWorkItemRequest $request, int $workItem): JsonResponse
    {
        try {
            $item = $this->dashboardService->updateWorkItem(
                $request->user(),
                $workItem,
                $request->validated()
            );

            if (! $item) {
                return ResponseHelper::notFound('Work item not found.');
            }

            return ResponseHelper::success(
                new WorkItemResource($item),
                "Updated {$item->item_code}."
            );
        } catch (Throwable) {
            return ResponseHelper::error(
                'Could not update work item right now.',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /* change work item stage inline */
    public function changeStage(UpdateWorkItemStageRequest $request, int $workItem): JsonResponse
    {
        try {
            $item = $this->dashboardService->changeStage(
                $request->user(),
                $workItem,
                $request->validated('stage')
            );

            if (! $item) {
                return ResponseHelper::notFound('Work item not found.');
            }

            return ResponseHelper::success(
                new WorkItemResource($item),
                "{$item->item_code} stage updated."
            );
        } catch (Throwable) {
            return ResponseHelper::error(
                'Could not update stage right now.',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /* soft delete work item */
    public function destroyWorkItem(Request $request, int $workItem): JsonResponse
    {
        try {
            $deleted = $this->dashboardService->deleteWorkItem($request->user(), $workItem);

            if (! $deleted) {
                return ResponseHelper::notFound('Work item not found.');
            }

            return ResponseHelper::success(null, 'Work item deleted.');
        } catch (Throwable) {
            return ResponseHelper::error(
                'Could not delete work item right now.',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /* mark single notification as read */
    public function markNotificationRead(Request $request, int $notification): JsonResponse
    {
        $updated = $this->dashboardService->markNotificationRead($request->user(), $notification);

        if (! $updated) {
            return ResponseHelper::notFound('Notification not found.');
        }

        return ResponseHelper::success(null, 'Notification marked as read.');
    }

    /* mark all notifications as read */
    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        $count = $this->dashboardService->markAllNotificationsRead($request->user());

        return ResponseHelper::success(['updated' => $count], 'All notifications marked as read.');
    }

    /* transform snapshot resources for json */
    private function formatSnapshot(array $snapshot): array
    {
        return [
            'projects' => ProjectResource::collection($snapshot['projects'])->resolve(),
            'active_project_id' => $snapshot['active_project_id'],
            'kpis' => $snapshot['kpis'],
            'stage_counts' => $snapshot['stage_counts'],
            'queue_items' => WorkItemResource::collection($snapshot['queue_items'])->resolve(),
            'upcoming_items' => WorkItemResource::collection($snapshot['upcoming_items'])->resolve(),
            'trend' => $snapshot['trend'],
            'notifications' => NotificationResource::collection($snapshot['notifications'])->resolve(),
            'unread_count' => $snapshot['unread_count'],
        ];
    }
}
