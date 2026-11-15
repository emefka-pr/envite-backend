<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'thumbnail',
    'preview_url',
    'component_slug',
    'category',
    'tier_id',
    'status',
])]
class Template extends Model
{
    protected function casts(): array
    {
        return [];
    }

    public function tier(): BelongsTo
    {
        return $this->belongsTo(TemplateTier::class, 'tier_id');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /**
     * A template needs an order only when its tier is priced.
     *
     * The relation is read through `tier`; callers should eager load it to
     * avoid a query per template in a listing.
     */
    public function requiresPayment(): bool
    {
        return (float) ($this->tier?->price ?? 0) > 0;
    }
}
