<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Security headers
    |--------------------------------------------------------------------------
    |
    | Sent on every response by App\Http\Middleware\SecurityHeaders.
    | Override values via environment variables without editing code.
    |
    */

    'enabled' => env('SECURITY_HEADERS_ENABLED', true),

    /*
    | Content-Security-Policy.
    |
    | Kept installable for Inertia + Vite + Google Fonts. The production
    | build served from public/build uses same-origin scripts/styles, but
    | unsafe-inline is retained for Alpine/Vite inline bootstrapping and
    | Inertia's page payload. Tokens such as ?to= are never embedded in JS.
    |
    */
    'csp' => env(
        'SECURITY_CSP',
        "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://fonts.googleapis.com https://fonts.gstatic.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; img-src 'self' data: https: blob:; font-src 'self' data: https://fonts.gstatic.com; connect-src 'self' https:; media-src 'self' https: data:; frame-src https:; frame-ancestors 'self'; base-uri 'self'; form-action 'self'"
    ),

    'referrer_policy' => env('SECURITY_REFERRER_POLICY', 'strict-origin-when-cross-origin'),

    'frame_options' => env('SECURITY_FRAME_OPTIONS', 'SAMEORIGIN'),

    'permissions_policy' => env('SECURITY_PERMISSIONS_POLICY', 'camera=(), microphone=(), geolocation=()'),

    'hsts_enabled' => env('SECURITY_HSTS_ENABLED', true),

    'hsts' => env('SECURITY_HSTS', 'max-age=31536000; includeSubDomains'),
];
