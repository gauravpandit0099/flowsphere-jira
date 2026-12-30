<?php

namespace App\Providers;

use App\Services\AuthService;
use App\Services\BoardService;
use App\Services\Contracts\AuthServiceInterface;
use App\Services\Contracts\BoardServiceInterface;
use App\Services\Contracts\DashboardServiceInterface;
use App\Services\DashboardService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /* bind service contracts */
    public function register(): void
    {
        $this->app->bind(AuthServiceInterface::class, AuthService::class);
        $this->app->bind(DashboardServiceInterface::class, DashboardService::class);
        $this->app->bind(BoardServiceInterface::class, BoardService::class);
    }

    /* bootstrap application services */
    public function boot(): void
    {
        /* register future bindings here */
    }
}
