<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cloudflare Cache Purge
    |--------------------------------------------------------------------------
    |
    | Media is served with `Cache-Control: immutable`, so Cloudflare may keep a
    | copy at the edge for a year. Deleting the object from the bucket is
    | therefore not enough when a customer removes a photo: the cached copy
    | stays readable at its URL. When a zone id and an API token carrying the
    | "Cache Purge" permission are present, deletes also evict those URLs.
    |
    | Leave both empty to disable. That is the correct setting for the local
    | `public` disk, where nothing sits behind a CDN.
    |
    */

    'purge' => [
        'zone_id' => env('CLOUDFLARE_ZONE_ID'),
        'token' => env('CLOUDFLARE_CACHE_PURGE_TOKEN'),
        'endpoint' => 'https://api.cloudflare.com/client/v4',

        // Cloudflare accepts at most 30 files in a single purge request.
        'chunk' => 30,
    ],

];
