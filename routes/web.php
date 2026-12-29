<?php

use App\Http\Controllers\Auth\AuthViewController;
use App\Http\Controllers\Auth\AuthWebController;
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

/* protected workspace and profile routes */
Route::middleware(['auth', 'active.account'])->group(function (): void {
    Route::post('/logout', [AuthWebController::class, 'logout'])->name('logout');

    Route::get('/workspace', [WorkspaceController::class, 'home'])->name('workspace.home');

    Route::prefix('profile')->name('profile.')->group(function (): void {
        Route::get('/', [AuthViewController::class, 'showProfile'])->name('show');
        Route::put('/', [AuthWebController::class, 'updateProfile'])->name('update');
        Route::put('/password', [AuthWebController::class, 'changePassword'])->name('password');
    });
});
