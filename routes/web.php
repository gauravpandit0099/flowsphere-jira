<?php

use App\Http\Controllers\Auth\AuthViewController;
use App\Http\Controllers\Auth\AuthWebController;
use App\Http\Controllers\Web\BoardController;
use App\Http\Controllers\Web\DashboardDataController;
use App\Http\Controllers\Web\WorkspaceController;
use Illuminate\Support\Facades\Route;

/* redirect root by auth state */
Route::get('/', fn () => auth()->check()
    ? redirect()->route('workspace.home')
    : redirect()->route('login'));

/* guest auth routes */
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthViewController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthWebController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('login.attempt');

    Route::get('/register', [AuthViewController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthWebController::class, 'register'])->name('register.store');

    Route::get('/forgot-password', [AuthViewController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthWebController::class, 'sendResetLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [AuthViewController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthWebController::class, 'resetPassword'])->name('password.update');
});

/* protected workspace and dashboard routes */
Route::middleware(['auth', 'active.account'])->group(function (): void {
    Route::post('/logout', [AuthWebController::class, 'logout'])->name('logout');

    Route::get('/workspace', [WorkspaceController::class, 'home'])->name('workspace.home');

    /* interactive kanban and scrum board */
    Route::get('/board', [BoardController::class, 'index'])->name('board.index');
    Route::prefix('board/data')->name('board.data.')->middleware('force.json')->group(function (): void {
        Route::get('/', [BoardController::class, 'data'])->name('index');
        Route::patch('/move', [BoardController::class, 'moveCard'])->name('move');
        Route::post('/stages', [BoardController::class, 'storeStage'])->name('stages.store');
        Route::put('/stages/{stage}', [BoardController::class, 'updateStage'])->name('stages.update');
        Route::delete('/stages/{stage}', [BoardController::class, 'destroyStage'])->name('stages.destroy');
    });

    /* dashboard dynamic json endpoints */
    Route::prefix('workspace/data')->name('workspace.data.')->middleware('force.json')->group(function (): void {
        Route::get('/snapshot', [DashboardDataController::class, 'snapshot'])->name('snapshot');
        Route::get('/search', [DashboardDataController::class, 'search'])->name('search');

        Route::post('/projects', [DashboardDataController::class, 'storeProject'])->name('projects.store');

        Route::post('/work-items', [DashboardDataController::class, 'storeWorkItem'])->name('items.store');
        Route::put('/work-items/{workItem}', [DashboardDataController::class, 'updateWorkItem'])->name('items.update');
        Route::patch('/work-items/{workItem}/stage', [DashboardDataController::class, 'changeStage'])->name('items.stage');
        Route::delete('/work-items/{workItem}', [DashboardDataController::class, 'destroyWorkItem'])->name('items.destroy');

        Route::patch('/notifications/{notification}/read', [DashboardDataController::class, 'markNotificationRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [DashboardDataController::class, 'markAllNotificationsRead'])->name('notifications.readAll');
    });

    Route::prefix('profile')->name('profile.')->group(function (): void {
        Route::get('/', [AuthViewController::class, 'showProfile'])->name('show');
        Route::put('/', [AuthWebController::class, 'updateProfile'])->name('update');
        Route::put('/password', [AuthWebController::class, 'changePassword'])->name('password');
    });
});
