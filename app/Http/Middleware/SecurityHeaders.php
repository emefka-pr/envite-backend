<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! (bool) config('security.enabled', true)) {
            return $response;
        }

        $csp = (string) config('security.csp', '');

        if ($csp !== '') {
            $response->headers->set('Content-Security-Policy', $csp);
        }

        $response->headers->set('Referrer-Policy', (string) config('security.referrer_policy', 'strict-origin-when-cross-origin'));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', (string) config('security.frame_options', 'SAMEORIGIN'));
        $response->headers->set('Permissions-Policy', (string) config('security.permissions_policy', 'camera=(), microphone=(), geolocation=()'));

        if ($request->isSecure() && (bool) config('security.hsts_enabled', true)) {
            $response->headers->set('Strict-Transport-Security', (string) config('security.hsts', 'max-age=31536000; includeSubDomains'));
        }

        return $response;
    }
}
