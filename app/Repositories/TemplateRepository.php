<?php

namespace App\Repositories;

use App\Models\Template;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TemplateRepository
{
    public function getActive(): Collection
    {
        return Template::query()
            ->with('tier:id,name,slug,level,price,description')
            ->where('status', 'active')
            ->whereHas('tier', fn ($query) => $query->where('is_active', true))
            ->get([
                'id',
                'name',
                'slug',
                'category',
                'tier_id',
                'thumbnail',
                'preview_url',
            ])
            ->sortBy([
                ['tier.level', 'asc'],
                ['name', 'asc'],
            ])
            ->values();
    }

    public function paginate(int $perPage = 10): LengthAwarePaginator
    {
        return Template::with('tier:id,name,level,price')
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function find(int $id): ?Template
    {
        return Template::with('tier')->find($id);
    }

    public function slugExists(string $slug): bool
    {
        return Template::where('slug', $slug)->exists();
    }

    public function create(array $data): Template
    {
        return Template::create($this->withSlug($data));
    }

    public function update(Template $template, array $data): bool
    {
        return $template->update($this->withSlug($data));
    }

    public function delete(Template $template): bool
    {
        return $template->delete();
    }

    protected function withSlug(array $data): array
    {
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        if (empty($data['component_slug'])) {
            $data['component_slug'] = $data['slug'];
        }

        return $data;
    }
}
