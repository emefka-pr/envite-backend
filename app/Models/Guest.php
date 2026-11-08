<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'invitation_id',
    'name',
    'phone',
    'max_pax',
    'slug_code',
    'is_attending',
    'first_opened_at',
    'last_opened_at',
    'open_count',
])]
class Guest extends Model
{
    protected function casts(): array
    {
        return [
            'is_attending' => 'boolean',
            'max_pax' => 'integer',
            'first_opened_at' => 'datetime',
            'last_opened_at' => 'datetime',
            'open_count' => 'integer',
        ];
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function rsvp(): HasOne
    {
        return $this->hasOne(Rsvp::class);
    }
}
