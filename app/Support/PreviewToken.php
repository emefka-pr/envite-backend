<?php

namespace App\Support;

class PreviewToken
{
    /**
     * Build a signed, expiring preview token for one invitation slug.
     *
     * The signature is an HMAC over the slug + expiry using `APP_KEY`, so the
     * token cannot be reused for another invitation or extended by hand.
     */
    public function make(string $slug, int $minutes = 60): string
    {
        $expires = now()->addMinutes($minutes)->timestamp;
        $signature = $this->sign($slug, $expires);

        return "{$expires}.{$signature}";
    }

    /**
     * Validate a token; returns true only when the signature matches and the
     * expiry is still in the future.
     */
    public function isValid(string $slug, ?string $token): bool
    {
        if (! is_string($token) || ! preg_match('/^(\d{9,12})\.([a-f0-9]{64})$/', $token, $matches)) {
            return false;
        }

        [$raw, $expires, $signature] = $matches;
        unset($raw);

        if ((int) $expires < now()->timestamp) {
            return false;
        }

        return hash_equals($this->sign($slug, (int) $expires), $signature);
    }

    private function sign(string $slug, int $expires): string
    {
        return hash_hmac('sha256', "{$slug}|{$expires}", (string) config('app.key'));
    }
}
