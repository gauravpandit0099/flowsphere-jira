<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/* workspace landing page controller */
class WorkspaceController extends Controller
{
    /* show workspace home view */
    public function home(Request $request): View
    {
        $user = $request->user();
        $recentLogs = $user->authActivityLogs()->limit(6)->get();

        return view('workspace.home', [
            'user' => $user,
            'recentLogs' => $recentLogs,
        ]);
    }
}
