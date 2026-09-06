<?php

namespace App\Providers;

use App\Repositories\DashboardRepository;
use App\Repositories\InvitationRepository;
use App\Repositories\TemplateRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\DashboardService;
use App\Services\InvitationService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Repositories
        $this->app->singleton(UserRepository::class);
        $this->app->singleton(InvitationRepository::class);
        $this->app->singleton(DashboardRepository::class);
        $this->app->singleton(TemplateRepository::class);

        // Services
        $this->app->singleton(AuthService::class);
        $this->app->singleton(InvitationService::class);
        $this->app->singleton(DashboardService::class);
    }

    public function boot(): void
    {
        JsonResource::withoutWrapping();

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinutes(30, 5)->by($request->input('email') ?: $request->ip()),
        ]);

        RateLimiter::for('register', fn (Request $request) => [
            Limit::perMinutes(180, 3)->by($request->ip()),
        ]);

        RateLimiter::for('ping', fn (Request $request) => [
            Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()),
        ]);

        RateLimiter::for('api', fn (Request $request) => [
            Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()),
        ]);
    }
}
