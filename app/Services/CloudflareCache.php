<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Evicts media URLs from Cloudflare's edge cache.
 *
 * Uploaded files are random-named and never rewritten, so they are served with
 * `Cache-Control: immutable` and may sit at the edge for a year — that is what
 * keeps egress near zero. The flip side is that deleting an object from the
 * bucket leaves the cached copy readable at its URL, which is not what a
 * customer expects after removing a photo. Purging closes that gap.
 *
 * Everything here is best effort: a purge failure must never break the delete
 * that triggered it, so errors are logged and swallowed.
 */
class CloudflareCache
{
    public function __construct(
        protected ?string $zoneId,
        protected ?string $token,
        protected string $endpoint = 'https://api.cloudflare.com/client/v4',
        protected int $chunkSize = 30,
    ) {}

    /**
     * Purge is only attempted when both a zone and a token are configured.
     */
    public function enabled(): bool
    {
        return filled($this->zoneId) && filled($this->token);
    }

    /**
     * Evict the given URLs from the edge cache.
     *
     * @param  array<int, string>  $urls
     * @return int Number of URLs accepted by Cloudflare.
     */
    public function purge(array $urls): int
    {
        $urls = array_values(array_unique(array_filter($urls)));

        if (! $this->enabled() || $urls === []) {
            return 0;
        }

        $purged = 0;

        foreach (array_chunk($urls, max(1, $this->chunkSize)) as $chunk) {
            try {
                $response = Http::withToken((string) $this->token)
                    ->acceptJson()
                    ->timeout(10)
                    ->post("{$this->endpoint}/zones/{$this->zoneId}/purge_cache", [
                        'files' => $chunk,
                    ]);

                if ($response->successful() && $response->json('success') === true) {
                    $purged += count($chunk);

                    continue;
                }

                Log::warning('Cloudflare cache purge rejected', [
                    'status' => $response->status(),
                    'errors' => $response->json('errors'),
                ]);
            } catch (Throwable $e) {
                Log::warning('Cloudflare cache purge failed', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return $purged;
    }
}
