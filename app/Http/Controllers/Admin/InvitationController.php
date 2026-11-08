<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SetInvitationPublishRequest;
use App\Http\Requests\Admin\ToggleWishRequest;
use App\Models\Rsvp;
use App\Services\InvitationService;
use App\Services\RsvpService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    public function __construct(
        protected InvitationService $invitationService,
        protected RsvpService $rsvpService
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
                'customer_name' => $invitation->user?->name,
                'customer_email' => $invitation->user?->email,
                'template_name' => $invitation->template?->name,
                'is_published' => $invitation->is_published,
                'view_count' => $invitation->view_count,
                'expired_at' => $invitation->expired_at?->format('Y-m-d'),
                'guests_count' => $invitation->guests()->count(),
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

        $this->rsvpService->setHidden($invitation, $rsvp, $request->boolean('is_hidden'));

        return back()->with('success', 'Status ucapan diperbarui.');
    }

    public function setPublish(SetInvitationPublishRequest $request, int $id): RedirectResponse
    {
        $invitation = $this->invitationService->findForAdmin($id);

        abort_unless($invitation !== null, 404);

        $this->invitationService->setPublished($invitation, $request->boolean('is_published'));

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
}
