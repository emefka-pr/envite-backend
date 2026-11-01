<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\User;
use App\Repositories\InvitationRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class InvitationService
{
    public function __construct(
        protected InvitationRepository $invitations
    ) {}

    public function getForUser(User $user): ?Invitation
    {
        return $this->invitations->findByUser($user);
    }

    public function listForAdmin(?bool $published = null, int $perPage = 10)
    {
        return $this->invitations->paginateForAdmin($published, $perPage);
    }

    public function findForAdmin(int $id): ?Invitation
    {
        return $this->invitations->find($id);
    }

    public function setPublished(Invitation $invitation, bool $published): Invitation
    {
        $invitation->update(['is_published' => $published]);

        return $invitation->refresh();
    }

    /**
     * Publish or unpublish the authenticated customer's own invitation.
     */
    public function setPublishedForUser(User $user, bool $published): Invitation
    {
        $invitation = $this->invitations->findByUser($user);

        if (! $invitation) {
            throw ValidationException::withMessages([
                'invitation' => ['Invitation not found.'],
            ]);
        }

        return $this->setPublished($invitation, $published);
    }

    public function createForUser(User $user, array $data): Invitation
    {
        if ($this->invitations->findByUser($user)) {
            throw ValidationException::withMessages([
                'template_id' => ['You are only allowed to have one invitation.'],
            ]);
        }

        return $this->invitations->createForUser($user, $data);
    }

    public function updateForUser(User $user, array $data): Invitation
    {
        $invitation = $this->invitations->findByUser($user);

        if (! $invitation) {
            throw ValidationException::withMessages([
                'invitation' => ['Invitation not found.'],
            ]);
        }

        $this->invitations->update($invitation, $data);

        return $invitation->refresh();
    }

    public function uploadCover(User $user, UploadedFile $file): string
    {
        $invitation = $this->invitations->findByUser($user);

        if (! $invitation) {
            throw ValidationException::withMessages([
                'invitation' => ['Invitation not found.'],
            ]);
        }

        // Replace, don't accumulate: drop the previous file from storage.
        if ($invitation->cover_image) {
            Storage::disk('public')->delete($invitation->cover_image);
        }

        $path = $file->store('invitations/covers', 'public');
        $invitation->cover_image = $path;
        $invitation->save();

        return $path;
    }

    public function deleteCover(User $user): void
    {
        $invitation = $this->invitations->findByUser($user);

        if (! $invitation) {
            throw ValidationException::withMessages([
                'invitation' => ['Invitation not found.'],
            ]);
        }

        if ($invitation->cover_image) {
            Storage::disk('public')->delete($invitation->cover_image);
        }

        $invitation->cover_image = null;
        $invitation->save();
    }

    public function deleteGalleryImage(User $user, string $path): void
    {
        $invitation = $this->invitations->findByUser($user);

        if (! $invitation) {
            throw ValidationException::withMessages([
                'invitation' => ['Invitation not found.'],
            ]);
        }

        $gallery = $invitation->gallery ?? [];

        // Only ever delete a path that actually belongs to this invitation.
        if (! in_array($path, $gallery, true)) {
            throw ValidationException::withMessages([
                'gallery' => ['Foto tidak ditemukan pada galeri undangan ini.'],
            ]);
        }

        Storage::disk('public')->delete($path);

        $this->invitations->replaceGallery(
            $invitation,
            array_values(array_filter($gallery, fn ($item) => $item !== $path))
        );
    }

    public function uploadGallery(User $user, array $files): array
    {
        $invitation = $this->invitations->findByUser($user);

        if (! $invitation) {
            throw ValidationException::withMessages([
                'invitation' => ['Invitation not found.'],
            ]);
        }

        $paths = [];
        foreach ($files as $file) {
            $paths[] = $file->store('invitations/gallery', 'public');
        }

        $this->invitations->appendGallery($invitation, $paths);

        return $invitation->gallery;
    }
}
