<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'level',
    'price',
    'description',
    'is_active',
])]
class TemplateTier extends Model
{
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function templates(): HasMany
    {
        return $this->hasMany(Template::class, 'tier_id');
    }

    public function isFree(): bool
    {
        return (float) $this->price <= 0;
    }
}
