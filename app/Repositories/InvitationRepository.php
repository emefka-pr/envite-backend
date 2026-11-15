<?php

namespace App\Repositories;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class InvitationRepository
{
    public function findByUser(User $user): ?Invitation
    {
        return $user->invitations()->with('template.tier')->first();
    }

    public function findBySlug(string $slug): ?Invitation
    {
        return Invitation::with('template')->where('slug', $slug)->first();
    }

    public function paginateForAdmin(?bool $published = null, int $perPage = 10): LengthAwarePaginator
    {
        return Invitation::query()
            ->with(['user:id,name', 'template:id,name'])
            ->when($published !== null, fn ($query) => $query->where('is_published', $published))
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function find(int $id): ?Invitation
    {
        return Invitation::find($id);
    }

    public function slugExists(string $slug): bool
    {
        return Invitation::where('slug', $slug)->exists();
    }

    public function createForUser(User $user, array $data): Invitation
    {
        return $user->invitations()->create([
            'template_id' => $data['template_id'],
            'slug' => $this->generateSlug($data['groom_name'], $data['bride_name']),
            'groom_name' => $data['groom_name'],
            'bride_name' => $data['bride_name'],
        ]);
    }

    public function update(Invitation $invitation, array $data): bool
    {
        return $invitation->update($data);
    }

    public function appendGallery(Invitation $invitation, array $paths): Invitation
    {
        $invitation->gallery = array_merge($invitation->gallery ?? [], $paths);
        $invitation->save();

        return $invitation;
    }

    public function replaceGallery(Invitation $invitation, array $paths): Invitation
    {
        $invitation->gallery = array_values($paths);
        $invitation->save();

        return $invitation;
    }

    public function generateSlug(string $groomName, string $brideName): string
    {
        $base = Str::slug($groomName.'-'.$brideName);

        do {
            $slug = $base.'-'.Str::random(4);
        } while ($this->slugExists($slug));

        return $slug;
    }
}
