<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\Dashboard\NotificationResource;
use App\Http\Resources\Dashboard\ProjectResource;
use App\Http\Resources\Dashboard\WorkItemResource;
use App\Services\Contracts\DashboardServiceInterface;
use Illuminate\Http\Request;
use Illuminate\View\View;

/* workspace dashboard page controller */
class WorkspaceController extends Controller
{
    public function __construct(
        private readonly DashboardServiceInterface $dashboardService
    ) {}

    /* show dynamic dashboard home view */
    public function home(Request $request): View
    {
        $user = $request->user();
        $snapshot = $this->dashboardService->getSnapshot($user, [
            'project_id' => $request->query('project'),
        ]);

        $initialPayload = [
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

        return view('workspace.home', [
            'user' => $user,
            'snapshot' => $initialPayload,
        ]);
    }
}
