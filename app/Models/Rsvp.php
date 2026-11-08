<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'invitation_id',
    'guest_id',
    'name',
    'attendance',
    'guests',
    'message',
    'is_hidden',
])]
class Rsvp extends Model
{
    protected function casts(): array
    {
        return [
            'guests' => 'integer',
            'is_hidden' => 'boolean',
        ];
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }
}
