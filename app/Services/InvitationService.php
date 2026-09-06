<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\User;
use App\Repositories\InvitationRepository;
use Illuminate\Http\UploadedFile;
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

        $path = $file->store('invitations/covers', 'public');
        $invitation->cover_image = $path;
        $invitation->save();

        return $path;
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
