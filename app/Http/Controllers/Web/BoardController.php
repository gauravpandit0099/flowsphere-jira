<?php

namespace App\Http\Controllers\Web;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Board\MoveBoardCardRequest;
use App\Http\Requests\Board\StoreBoardStageRequest;
use App\Http\Requests\Board\UpdateBoardStageRequest;
use App\Http\Resources\Board\WorkflowStageResource;
use App\Http\Resources\Dashboard\ProjectResource;
use App\Http\Resources\Dashboard\WorkItemResource;
use App\Services\Contracts\BoardServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Throwable;

/* interactive drag and drop board controller */
class BoardController extends Controller
{
    public function __construct(
        private readonly BoardServiceInterface $boardService
    ) {}

    /* show full width board page */
    public function index(Request $request): View
    {
        $projectId = $request->query('project') ? (int) $request->query('project') : null;
        $data = $this->boardService->getBoardData($request->user(), $projectId);

        return view('board.index', [
            'user' => $request->user(),
            'boardPayload' => $this->formatPayload($data),
        ]);
    }

    /* return filtered board json payload */
    public function data(Request $request): JsonResponse
    {
        $projectId = $request->query('project_id') ? (int) $request->query('project_id') : null;
        $data = $this->boardService->getBoardData(
            $request->user(),
            $projectId,
            $request->only(['kind', 'urgency', 'q'])
        );

        return ResponseHelper::success($this->formatPayload($data), 'Board loaded.');
    }

    /* persist dragged card position */
    public function moveCard(MoveBoardCardRequest $request): JsonResponse
    {
        try {
            $item = $this->boardService->moveCard(
                $request->user(),
                (int) $request->validated('item_id'),
                $request->validated('target_stage'),
                $request->validated('ordered_ids') ?? []
            );

            if (! $item) {
                return ResponseHelper::notFound('Card or column not found.');
            }

            return ResponseHelper::success(new WorkItemResource($item), "{$item->item_code} moved.");
        } catch (Throwable) {
            return ResponseHelper::error('Could not move card right now.', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /* create custom workflow column */
    public function storeStage(StoreBoardStageRequest $request): JsonResponse
    {
        try {
            $stage = $this->boardService->createStage(
                $request->user(),
                (int) $request->validated('project_id'),
                $request->validated()
            );

            if (! $stage) {
                return ResponseHelper::notFound('Project not found.');
            }

            return ResponseHelper::success(
                new WorkflowStageResource($stage),
                "Column '{$stage->name}' created.",
                Response::HTTP_CREATED
            );
        } catch (Throwable) {
            return ResponseHelper::error('Could not create column right now.', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /* update workflow column settings */
    public function updateStage(UpdateBoardStageRequest $request, int $stage): JsonResponse
    {
        try {
            $updated = $this->boardService->updateStage(
                $request->user(),
                $stage,
                $request->validated()
            );

            if (! $updated) {
                return ResponseHelper::notFound('Column not found.');
            }

            return ResponseHelper::success(new WorkflowStageResource($updated), "Column '{$updated->name}' updated.");
        } catch (Throwable) {
            return ResponseHelper::error('Could not update column right now.', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /* delete empty workflow column */
    public function destroyStage(Request $request, int $stage): JsonResponse
    {
        try {
            $result = $this->boardService->deleteStage($request->user(), $stage);

            if (! $result['ok']) {
                return ResponseHelper::error($result['message'], $result['status']);
            }

            return ResponseHelper::success(null, $result['message']);
        } catch (Throwable) {
            return ResponseHelper::error('Could not delete column right now.', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /* shape board payload for json */
    private function formatPayload(array $data): array
    {
        return [
            'projects' => ProjectResource::collection($data['projects'])->resolve(),
            'active_project' => $data['active_project']
                ? (new ProjectResource($data['active_project']))->resolve()
                : null,
            'stages' => WorkflowStageResource::collection($data['stages'])->resolve(),
            'items' => WorkItemResource::collection($data['items'])->resolve(),
        ];
    }
}
