<?php

use App\Http\Controllers\Api\V1\AuthApiController;
use Illuminate\Support\Facades\Route;

/* versioned api routes */
Route::prefix('v1')->name('api.v1.')->group(function (): void {
    /* public auth api endpoints */
    Route::prefix('auth')->name('auth.')->group(function (): void {
        Route::post('/register', [AuthApiController::class, 'register'])->name('register');
        Route::post('/login', [AuthApiController::class, 'login'])
            ->middleware('throttle:6,1')
            ->name('login');
        Route::post('/forgot-password', [AuthApiController::class, 'forgotPassword'])
            ->middleware('throttle:5,1')
            ->name('password.email');
        Route::post('/reset-password', [AuthApiController::class, 'resetPassword'])->name('password.reset');

        /* sanctum protected auth endpoints */
        Route::middleware(['auth:sanctum', 'active.account'])->group(function (): void {
            Route::get('/me', [AuthApiController::class, 'me'])->name('me');
            Route::post('/logout', [AuthApiController::class, 'logout'])->name('logout');
            Route::post('/profile', [AuthApiController::class, 'updateProfile'])->name('profile.update');
            Route::put('/password', [AuthApiController::class, 'changePassword'])->name('password.update');
        });
    });
});
