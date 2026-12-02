<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'template_id',
    'slug',
    'groom_name',
    'bride_name',
    'groom_nickname',
    'bride_nickname',
    'groom_parents',
    'bride_parents',
    'akad_date',
    'akad_location',
    'resepsi_date',
    'resepsi_location',
    'venue_name',
    'location_map_url',
    'cover_image',
    'groom_photo',
    'bride_photo',
    'gallery',
    'story',
    'whatsapp_template',
    'music_url',
    'timezone',
    'gift_accounts',
    'gift_address',
    'gift_qris_image',
    'is_published',
    'expired_at',
    'view_count',
])]
class Invitation extends Model
{
    protected function casts(): array
    {
        return [
            'gallery' => 'array',
            'gift_accounts' => 'array',
            'akad_date' => 'datetime',
            'resepsi_date' => 'datetime',
            'expired_at' => 'date',
            'is_published' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class);
    }

    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }

    public function rsvps(): HasMany
    {
        return $this->hasMany(Rsvp::class);
    }

    /**
     * Invitations the public may open: published and not past their expiry date.
     * The expiry date itself is inclusive, so an invitation remains visible for
     * the whole day it expires.
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where(function (Builder $query) {
                $query->whereNull('expired_at')
                    ->orWhereDate('expired_at', '>=', today());
            });
    }
}
