<?php

namespace App\Repositories;

use App\Models\TemplateTier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TemplateTierRepository
{
    public function getActive(): Collection
    {
        return TemplateTier::where('is_active', true)
            ->orderBy('level')
            ->get(['id', 'name', 'slug', 'level', 'price', 'description']);
    }

    public function paginate(int $perPage = 10): LengthAwarePaginator
    {
        return TemplateTier::query()
            ->withCount('templates')
            ->orderBy('level')
            ->paginate($perPage);
    }

    public function find(int $id): ?TemplateTier
    {
        return TemplateTier::find($id);
    }

    public function slugExists(string $slug, ?int $ignoreId = null): bool
    {
        return TemplateTier::where('slug', $slug)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function levelExists(int $level, ?int $ignoreId = null): bool
    {
        return TemplateTier::where('level', $level)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function create(array $data): TemplateTier
    {
        return TemplateTier::create($this->withSlug($data));
    }

    public function update(TemplateTier $tier, array $data): bool
    {
        return $tier->update($this->withSlug($data, $tier));
    }

    public function delete(TemplateTier $tier): bool
    {
        return $tier->delete();
    }

    protected function withSlug(array $data, ?TemplateTier $tier = null): array
    {
        if (empty($data['slug'])) {
            $data['slug'] = $tier?->slug ?: Str::slug((string) $data['name']);
        }

        return $data;
    }
}
