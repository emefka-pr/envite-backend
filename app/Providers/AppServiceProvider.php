<?php

namespace App\Providers;

use App\Repositories\DashboardRepository;
use App\Repositories\GuestRepository;
use App\Repositories\InvitationRepository;
use App\Repositories\RsvpRepository;
use App\Repositories\TemplateRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\DashboardService;
use App\Services\GuestService;
use App\Services\InvitationService;
use App\Services\RsvpService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Repositories
        $this->app->singleton(UserRepository::class);
        $this->app->singleton(InvitationRepository::class);
        $this->app->singleton(GuestRepository::class);
        $this->app->singleton(DashboardRepository::class);
        $this->app->singleton(TemplateRepository::class);
        $this->app->singleton(RsvpRepository::class);

        // Services
        $this->app->singleton(AuthService::class);
        $this->app->singleton(InvitationService::class);
        $this->app->singleton(GuestService::class);
        $this->app->singleton(DashboardService::class);
        $this->app->singleton(RsvpService::class);
    }

    public function boot(): void
    {
        JsonResource::withoutWrapping();

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(
                Str::lower($request->input('email')).'|'.$request->ip(),
            ),
        ]);

        RateLimiter::for('register', fn (Request $request) => [
            Limit::perMinute(5)->by($request->ip()),
        ]);

        RateLimiter::for('ping', fn (Request $request) => [
            Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()),
        ]);

        RateLimiter::for('api', fn (Request $request) => [
            Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()),
        ]);
    }
}
