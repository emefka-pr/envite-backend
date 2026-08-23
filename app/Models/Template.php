<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'thumbnail',
    'preview_url',
    'component_slug',
    'category',
    'is_premium',
    'price',
    'status',
])]
class Template extends Model
{
    protected function casts(): array
    {
        return [
            'is_premium' => 'boolean',
            'price' => 'decimal:2',
        ];
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }
}
