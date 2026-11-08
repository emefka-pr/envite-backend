<?php

namespace App\Support;

class PhoneNumber
{
    /**
     * Normalise an Indonesian mobile number to the `62…` form WhatsApp expects.
     *
     * Accepts `08…`, `628…`, `+62 8…`, `62-8…` and separators in between.
     * Returns null when the input cannot be a plausible Indonesian number.
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        // Keep digits only, then drop a leading international prefix.
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        } elseif (str_starts_with($digits, '620')) {
            $digits = '62'.substr($digits, 3);
        }

        // 62 + 8–12 digits is the realistic range for Indonesian mobiles.
        if (! preg_match('/^628\d{7,11}$/', $digits)) {
            return null;
        }

        return $digits;
    }
}
