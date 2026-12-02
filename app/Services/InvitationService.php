<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\User;
use App\Notifications\InvitationPublishedNotification;
use App\Repositories\InvitationRepository;
use App\Support\MediaDisk;
use App\Support\PreviewToken;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class InvitationService
{
    /** Whole-invitation gallery limit. */
    public const MAX_GALLERY = 12;

    /** Days an automatically-expiring invitation stays live after the reception. */
    public const AUTO_EXPIRY_DAYS = 30;

    public function __construct(
        protected InvitationRepository $invitations,
        protected OrderService $orders,
        protected ImageUploadService $images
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
        $attributes = ['is_published' => $published];

        if ($published && empty($invitation->expired_at) && $invitation->resepsi_date) {
            $attributes['expired_at'] = $invitation->resepsi_date->copy()->addDays(self::AUTO_EXPIRY_DAYS)->toDateString();
        }

        $invitation->update($attributes);

        return $invitation->refresh();
    }

    /**
     * Publish or unpublish the authenticated customer's own invitation.
     *
     * Publishing a premium template requires a paid order; premium gating is
     * enforced here (not in the controller) so every entry point obeys it.
     */
    public function setPublishedForUser(User $user, bool $published): Invitation
    {
        $invitation = $this->invitations->findByUser($user);

        if (! $invitation) {
            throw ValidationException::withMessages([
                'invitation' => ['Invitation not found.'],
            ]);
        }

        if ($published && ! $this->orders->isPaidForCurrentTemplate($invitation)) {
            throw ValidationException::withMessages([
                'invitation' => ['Template premium memerlukan pembayaran sebelum undangan dapat dipublikasikan.'],
            ]);
        }

        $result = $this->setPublished($invitation, $published);

        if ($published) {
            $this->notifyPublished($result);
        }

        return $result;
    }

    /**
     * Best-effort confirmation email. A mail failure must never roll back
     * an already-successful publish, so errors are swallowed.
     */
    protected function notifyPublished(Invitation $invitation): void
    {
        try {
            $owner = $invitation->user;
            if (! $owner) {
                return;
            }

            $frontendUrl = rtrim((string) config('app.frontend_url'), '/');
            $token = app(PreviewToken::class)->make($invitation->slug);
            $shareUrl = "{$frontendUrl}/{$invitation->slug}?preview={$token}";

            Notification::send($owner, new InvitationPublishedNotification($invitation, $shareUrl));
        } catch (\Throwable) {
            // Intentionally ignored.
        }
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

        $previousTemplateId = $invitation->template_id;

        $this->invitations->update($invitation, $data);

        $invitation = $invitation->refresh()->load('template.tier');

        // A premium template selected here needs a pending order to pay.
        $this->orders->syncPendingOrderFor($invitation);

        // Switching to a premium template without a paid order silently
        // unpublishes the invitation instead of leaving it live.
        if (
            $previousTemplateId !== $invitation->template_id
            && $invitation->is_published
            && ! $this->orders->isPaidForCurrentTemplate($invitation)
        ) {
            $this->setPublished($invitation, false);
        }

        return $invitation;
    }

    public function uploadCover(User $user, UploadedFile $file): string
    {
        $invitation = $this->invitations->findByUser($user);

        if (! $invitation) {
            throw ValidationException::withMessages([
                'invitation' => ['Invitation not found.'],
            ]);
        }

        // Write the new file first: with remote storage a failed upload throws,
        // and the existing cover must not be lost in that case.
        $previous = $invitation->cover_image;

        $path = $this->images->store($file, 'invitations/covers', maxWidth: 1600);
        $invitation->cover_image = $path;
        $invitation->save();

        if ($previous) {
            MediaDisk::forget($previous);
        }

        return $path;
    }

    public function uploadGroomPhoto(User $user, UploadedFile $file): string
    {
        return $this->replaceCouplePhoto($user, $file, 'groom_photo', 'groom_photo');
    }

    public function uploadBridePhoto(User $user, UploadedFile $file): string
    {
        return $this->replaceCouplePhoto($user, $file, 'bride_photo', 'bride_photo');
    }

    public function deleteGroomPhoto(User $user): void
    {
        $this->deleteCouplePhoto($user, 'groom_photo');
    }

    public function deleteBridePhoto(User $user): void
    {
        $this->deleteCouplePhoto($user, 'bride_photo');
    }

    protected function replaceCouplePhoto(User $user, UploadedFile $file, string $column, string $errorKey): string
    {
        $invitation = $this->invitations->findByUser($user);

        if (! $invitation) {
            throw ValidationException::withMessages([
                'invitation' => ['Invitation not found.'],
            ]);
        }

        // Write the new file first: with remote storage a failed upload throws,
        // and the existing photo must not be lost in that case.
        $previous = $invitation->{$column};

        $path = $this->images->store(
            $file,
            'invitations/couple',
            maxWidth: 1200,
            minWidth: 400
        );
        $invitation->{$column} = $path;
        $invitation->save();

        if ($previous) {
            MediaDisk::forget($previous);
        }

        return $path;
    }

    protected function deleteCouplePhoto(User $user, string $column): void
    {
        $invitation = $this->invitations->findByUser($user);

        if (! $invitation) {
            throw ValidationException::withMessages([
                'invitation' => ['Invitation not found.'],
            ]);
        }

        if ($invitation->{$column}) {
            MediaDisk::forget($invitation->{$column});
        }

        $invitation->{$column} = null;
        $invitation->save();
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
            MediaDisk::forget($invitation->cover_image);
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

        MediaDisk::forget($path);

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

        $gallery = $invitation->gallery ?? [];
        $remaining = self::MAX_GALLERY - count($gallery);

        if ($remaining <= 0) {
            throw ValidationException::withMessages([
                'gallery' => ['Galeri sudah mencapai batas '.self::MAX_GALLERY.' foto.'],
            ]);
        }

        if (count($files) > $remaining) {
            throw ValidationException::withMessages([
                'gallery' => ["Hanya bisa menambah {$remaining} foto lagi (maksimal ".self::MAX_GALLERY.').'],
            ]);
        }

        $paths = [];
        foreach ($files as $file) {
            $paths[] = $this->images->store($file, 'invitations/gallery', maxWidth: 1200);
        }

        $this->invitations->appendGallery($invitation, $paths);

        return $invitation->gallery;
    }

    public function uploadGiftQris(User $user, UploadedFile $file): string
    {
        $invitation = $this->invitations->findByUser($user);

        if (! $invitation) {
            throw ValidationException::withMessages([
                'invitation' => ['Invitation not found.'],
            ]);
        }

        $previous = $invitation->gift_qris_image;
        $path = $this->images->store($file, 'invitations/qris', maxWidth: 1200, minWidth: 0);
        $invitation->gift_qris_image = $path;
        $invitation->save();

        if ($previous) {
            MediaDisk::forget($previous);
        }

        return $path;
    }

    public function deleteGiftQris(User $user): void
    {
        $invitation = $this->invitations->findByUser($user);

        if (! $invitation) {
            throw ValidationException::withMessages([
                'invitation' => ['Invitation not found.'],
            ]);
        }

        if ($invitation->gift_qris_image) {
            MediaDisk::forget($invitation->gift_qris_image);
        }

        $invitation->gift_qris_image = null;
        $invitation->save();
    }
}
