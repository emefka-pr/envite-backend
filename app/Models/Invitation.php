<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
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
    'akad_date',
    'akad_location',
    'resepsi_date',
    'resepsi_location',
    'location_map_url',
    'cover_image',
    'gallery',
    'story',
    'music_url',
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
}
