<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class MusicUrl implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        $isYoutube = (bool) preg_match('#(youtube\.com|youtu\.be)#i', $value);
        $isAudioFile = (bool) preg_match('#\.(mp3|ogg|wav|m4a|aac|opus|flac)(\?.*)?$#i', $value);

        if (! $isYoutube && ! $isAudioFile) {
            $fail('The :attribute must be a YouTube link or a direct audio file URL (.mp3/.ogg/.wav).');
        }
    }
}
