<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Rsvp;
use App\Services\CsvExportService;
use App\Services\InvitationService;
use App\Services\RsvpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class RsvpController extends Controller
{
    public function __construct(
        protected InvitationService $invitationService,
        protected RsvpService $rsvpService,
        protected CsvExportService $csv
    ) {}

    public function index(Request $request): InertiaResponse
    {
        $invitation = $this->invitationService->getForUser($request->user());

        abort_unless($invitation !== null, 404, 'Invitation not found.');

        $attendance = $this->rsvpService->normalizeAttendanceFilter($request->query('attendance'));

        $result = $this->rsvpService->listForInvitation($invitation, $attendance);

        return Inertia::render('invitation/rsvps', [
            'invitation' => [
                'slug' => $invitation->slug,
                'groom_name' => $invitation->groom_name,
                'bride_name' => $invitation->bride_name,
                'is_published' => $invitation->is_published,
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
     * Hide/show one of the customer's own wishes in the public guestbook.
     */
    public function toggleHidden(Request $request, int $rsvp): RedirectResponse
    {
        $invitation = $this->invitationService->getForUser($request->user());

        abort_unless($invitation !== null, 404, 'Invitation not found.');

        try {
            $this->rsvpService->setHidden($invitation, $rsvp, $request->boolean('is_hidden'));
        } catch (ValidationException $e) {
            abort(404, 'RSVP not found.');
        }

        return back()->with('success', 'Status ucapan diperbarui.');
    }

    public function export(): Response
    {
        $invitation = $this->invitationService->getForUser(request()->user());

        abort_unless($invitation !== null, 404, 'Invitation not found.');

        return $this->csv->rsvpsForUser(request()->user(), $invitation);
    }
}
