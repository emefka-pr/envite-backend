<?php

namespace App\Providers;

use App\Repositories\DashboardRepository;
use App\Repositories\GuestRepository;
use App\Repositories\InvitationRepository;
use App\Repositories\OrderRepository;
use App\Repositories\RsvpRepository;
use App\Repositories\TemplateRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\CloudflareCache;
use App\Services\DashboardService;
use App\Services\GuestService;
use App\Services\ImageUploadService;
use App\Services\InvitationService;
use App\Services\OrderService;
use App\Services\RsvpService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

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
        $this->app->singleton(OrderRepository::class);

        // Services
        $this->app->singleton(AuthService::class);
        $this->app->singleton(InvitationService::class);
        $this->app->singleton(GuestService::class);
        $this->app->singleton(DashboardService::class);
        $this->app->singleton(RsvpService::class);
        $this->app->singleton(OrderService::class);
        $this->app->singleton(ImageUploadService::class, fn () => new ImageUploadService(
            new ImageManager(
                new Driver
            )
        ));

        // Best-effort edge purge after a media delete; disabled when the zone
        // and token are absent, which is the default for local storage.
        $this->app->singleton(CloudflareCache::class, fn () => new CloudflareCache(
            config('media.purge.zone_id'),
            config('media.purge.token'),
            (string) config('media.purge.endpoint'),
            (int) config('media.purge.chunk', 30),
        ));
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

        RateLimiter::for('password-email', fn (Request $request) => [
            Limit::perMinute(5)->by(
                Str::lower((string) $request->input('email')).'|'.$request->ip(),
            ),
        ]);

        RateLimiter::for('password-reset', fn (Request $request) => [
            Limit::perMinute(5)->by($request->ip()),
        ]);

        RateLimiter::for('verification', fn (Request $request) => [
            Limit::perMinute(6)->by($request->user()?->id ?: $request->ip()),
        ]);

        RateLimiter::for('verification-send', fn (Request $request) => [
            Limit::perMinute(5)->by(
                ($request->user()?->id ?? '').'|'.$request->ip(),
            ),
        ]);

        RateLimiter::for('ping', fn (Request $request) => [
            Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()),
        ]);

        RateLimiter::for('api', fn (Request $request) => [
            Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()),
        ]);

        // RSVP: the primary key is the guest token so guests sharing a venue
        // WiFi / carrier NAT do not block each other; a looser per-IP cap stays
        // as a bot guard.
        RateLimiter::for('rsvp', fn (Request $request) => [
            Limit::perMinute(5)->by('rsvp:token:'.$request->input('to')),
            Limit::perMinute(60)->by('rsvp:ip:'.$request->ip()),
        ]);

        // The other public endpoints are still bounded per IP, but a token,
        // when present, is a better key (one guest cannot starve the others).
        RateLimiter::for('invitation-public', fn (Request $request) => [
            Limit::perMinute(60)->by(
                'inv:'.
                ($request->query('to') ?: $request->route('slug') ?: $request->ip())
            ),
        ]);

        // The envelope beacon is keyed by the guest token, same as RSVP.
        RateLimiter::for('opened', fn (Request $request) => [
            Limit::perMinute(20)->by('opened:'.($request->input('to') ?: $request->ip())),
        ]);
    }
}
