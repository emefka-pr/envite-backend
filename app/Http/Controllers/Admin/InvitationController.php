<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SetInvitationPublishRequest;
use App\Http\Requests\Admin\ToggleWishRequest;
use App\Models\Invitation;
use App\Models\Rsvp;
use App\Services\AuditLogService;
use App\Services\InvitationService;
use App\Services\RsvpService;
use App\Support\PreviewToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    public function __construct(
        protected InvitationService $invitationService,
        protected RsvpService $rsvpService,
        protected AuditLogService $auditLogs
    ) {}

    public function index(): Response
    {
        $published = $this->publishedFilter();

        $paginator = $this->invitationService->listForAdmin($published)
            ->through(fn ($invitation) => [
                'id' => $invitation->id,
                'groom_name' => $invitation->groom_name,
                'bride_name' => $invitation->bride_name,
                'customer_name' => $invitation->user?->name,
                'template_name' => $invitation->template?->name,
                'is_published' => $invitation->is_published,
                'view_count' => $invitation->view_count,
                'expired_at' => $invitation->expired_at?->format('Y-m-d'),
            ]);

        return Inertia::render('admin/invitations', [
            'invitations' => $paginator,
            'filter' => $published,
        ]);
    }

    public function show(int $id): Response
    {
        $invitation = $this->invitationService->findForAdmin($id);

        abort_unless($invitation !== null, 404);

        $attendance = $this->rsvpService->normalizeAttendanceFilter(request()->query('attendance'));

        $result = $this->rsvpService->listForInvitation($invitation, $attendance);

        return Inertia::render('admin/invitations/show', [
            'invitation' => [
                'id' => $invitation->id,
                'slug' => $invitation->slug,
                'groom_name' => $invitation->groom_name,
                'bride_name' => $invitation->bride_name,
                'groom_nickname' => $invitation->groom_nickname,
                'bride_nickname' => $invitation->bride_nickname,
                'groom_parents' => $invitation->groom_parents,
                'bride_parents' => $invitation->bride_parents,
                'akad_date' => $this->serializeDate($invitation, $invitation->akad_date),
                'akad_location' => $invitation->akad_location,
                'resepsi_date' => $this->serializeDate($invitation, $invitation->resepsi_date),
                'resepsi_location' => $invitation->resepsi_location,
                'venue_name' => $invitation->venue_name,
                'location_map_url' => $invitation->location_map_url,
                'story' => $invitation->story,
                'music_url' => $invitation->music_url,
                'timezone' => $invitation->timezone ?: config('app.timezone'),
                'gift_accounts' => $invitation->gift_accounts ?? [],
                'gift_address' => $invitation->gift_address,
                // Raw stored paths: the Inertia page resolves them against the
                // shared `media_base_url` prop via useMediaUrl() (same as
                // the customer edit page), so no absolute URL is built here.
                'cover_image' => $invitation->cover_image,
                'groom_photo' => $invitation->groom_photo,
                'bride_photo' => $invitation->bride_photo,
                'gallery' => $invitation->gallery ?? [],
                'customer_name' => $invitation->user?->name,
                'customer_email' => $invitation->user?->email,
                'template_name' => $invitation->template?->name,
                'is_published' => $invitation->is_published,
                'view_count' => $invitation->view_count,
                'expired_at' => $invitation->expired_at?->format('Y-m-d'),
                'guests_count' => $invitation->guests()->count(),
                // Signed one-hour preview link to the public (Astro) invitation,
                // shown exactly as a guest would see it. Works for drafts too
                // and never counts as a guest open (same as the customer
                // dashboard draft preview).
                'draft_preview_url' => $this->draftPreviewUrl($invitation),
            ],
            'rsvps' => $result['rsvps']->through(fn (Rsvp $rsvp) => [
                'id' => $rsvp->id,
                'name' => $rsvp->name,
                'guest_name' => $rsvp->guest?->name,
                'attendance' => $rsvp->attendance,
                'guests' => $rsvp->guests,
                'message' => $rsvp->message,
                'is_hidden' => (bool) $rsvp->is_hidden,
                'created_at' => $rsvp->created_at->format('Y-m-d H:i'),
            ]),
            'summary' => $result['summary'],
            'filter' => $attendance,
        ]);
    }

    /**
     * Hide/show a wish from the admin invitation detail page.
     */
    public function toggleWish(ToggleWishRequest $request, int $id, int $rsvp): RedirectResponse
    {
        $invitation = $this->invitationService->findForAdmin($id);

        abort_unless($invitation !== null, 404);

        $record = $invitation->rsvps()->find($rsvp);
        $old = ['is_hidden' => $record ? (bool) $record->is_hidden : null];
        $this->rsvpService->setHidden($invitation, $rsvp, $request->boolean('is_hidden'));
        $this->auditLogs->record(
            $request->user(),
            'invitation.wish_visibility_updated',
            $record?->refresh(),
            $old,
            ['is_hidden' => $request->boolean('is_hidden')],
            $request
        );

        return back()->with('success', 'Status ucapan diperbarui.');
    }

    public function setPublish(SetInvitationPublishRequest $request, int $id): RedirectResponse
    {
        $invitation = $this->invitationService->findForAdmin($id);

        abort_unless($invitation !== null, 404);

        $old = ['is_published' => (bool) $invitation->is_published];
        $this->invitationService->setPublished($invitation, $request->boolean('is_published'));
        $this->auditLogs->record(
            $request->user(),
            'invitation.publish_updated',
            $invitation->refresh(),
            $old,
            ['is_published' => (bool) $invitation->is_published],
            $request
        );

        return back()->with('success', 'Invitation status updated.');
    }

    protected function publishedFilter(): ?bool
    {
        $filter = request()->query('published');

        return match ($filter) {
            '1', 'published' => true,
            '0', 'draft' => false,
            default => null,
        };
    }

    /**
     * Signed, one-hour preview link that works for drafts as well.
     */
    protected function draftPreviewUrl(Invitation $invitation): string
    {
        $frontendUrl = rtrim((string) config('app.frontend_url'), '/');
        $token = app(PreviewToken::class)->make($invitation->slug);

        return "{$frontendUrl}/{$invitation->slug}?preview={$token}";
    }

    /**
     * Serialise a stored wall-clock datetime as ISO 8601 carrying the
     * invitation's own UTC offset (same as InvitationResource).
     */
    protected function serializeDate(Invitation $invitation, ?Carbon $date): ?string
    {
        if ($date === null) {
            return null;
        }

        $timezone = $invitation->timezone ?: config('app.timezone');

        return Carbon::parse($date->format('Y-m-d H:i:s'), $timezone)->toIso8601String();
    }
}
