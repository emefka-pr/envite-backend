<?php

namespace App\Support;

use App\Services\CloudflareCache;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

/**
 * Single source of truth for where uploaded media lives.
 *
 * The database stores a relative object path; which disk that path belongs to
 * is a deployment decision (`MEDIA_DISK`). Anything that writes, deletes or
 * links to a stored file goes through this class, so switching between local
 * storage and an S3-compatible bucket (Cloudflare R2) needs no code change.
 */
class MediaDisk
{
    /**
     * Object names are random and never rewritten in place, so a CDN may keep
     * a copy forever without any risk of serving stale bytes.
     */
    public const CACHE_CONTROL = 'public, max-age=31536000, immutable';

    /**
     * Name of the configured media disk, e.g. `public` or `r2`.
     */
    public static function name(): string
    {
        return (string) config('filesystems.media_disk', 'public');
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(self::name());
    }

    /**
     * Turn a stored object path into an absolute URL.
     *
     * Values that are already absolute URLs are passed through untouched, so a
     * legacy row (or a column that legitimately holds a remote URL) keeps
     * working.
     */
    public static function url(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $path) === 1) {
            return $path;
        }

        return self::disk()->url($path);
    }

    /**
     * Map a list of stored paths to absolute URLs, dropping empty entries.
     *
     * @param  array<int, string|null>|null  $paths
     * @return array<int, string>
     */
    public static function urls(?array $paths): array
    {
        $urls = [];

        foreach ($paths ?? [] as $path) {
            if ($url = self::url($path)) {
                $urls[] = $url;
            }
        }

        return $urls;
    }

    /**
     * Base URL the media disk serves objects from, without a trailing slash.
     *
     * The Inertia dashboard receives this once as a shared prop and keeps raw
     * paths in its props (a gallery path doubles as the key used to delete the
     * photo), so only the origin has to move when the disk changes.
     */
    public static function baseUrl(): string
    {
        $configured = config('filesystems.disks.'.self::name().'.url');

        return rtrim($configured ?: url('/storage'), '/');
    }

    /**
     * Delete stored objects and evict their URLs from the edge cache.
     *
     * Every removal in the app goes through here instead of `disk()->delete()`
     * so that a deleted photo also disappears from Cloudflare's cache; without
     * the purge the URL keeps working for as long as the immutable copy lives.
     *
     * @param  string|array<int, string|null>|null  $paths
     */
    public static function forget(string|array|null $paths): void
    {
        $paths = array_values(array_filter(Arr::wrap($paths)));

        if ($paths === []) {
            return;
        }

        $urls = self::urls($paths);

        self::disk()->delete($paths);

        app(CloudflareCache::class)->purge($urls);
    }

    /**
     * Write options for an object: a cache header plus the content type
     * derived from its extension.
     *
     * The local driver ignores these keys; object storage (R2/S3) applies them
     * to the stored object, which is what makes CDN caching work.
     *
     * @return array<string, string>
     */
    public static function writeOptions(string $path): array
    {
        return [
            'CacheControl' => self::CACHE_CONTROL,
            'ContentType' => self::mimeType($path),
        ];
    }

    protected static function mimeType(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'webp' => 'image/webp',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            default => 'application/octet-stream',
        };
    }
}
