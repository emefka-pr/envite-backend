<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\InvitationResource;
use App\Models\Invitation;
use App\Models\Rsvp;
use App\Notifications\NewRsvpNotification;
use App\Services\GuestOpenTracker;
use App\Support\PreviewToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class InvitationPublicController extends Controller
{
    /**
     * Show a published invitation by slug.
     *
     * Access is restricted to guests holding a valid share token (?to=code).
     */
    public function show(Request $request, string $slug): InvitationResource|JsonResponse
    {
        // A valid signed preview token bypasses both the "published" check and
        // the guest-token requirement. It must be honoured whether or not the
        // invitation happens to be published already: the dashboard preview
        // button uses this path, and the invitation may be a draft or live.
        $previewToken = $request->query('preview');

        if (is_string($previewToken) && app(PreviewToken::class)->isValid($slug, $previewToken)) {
            $previewed = Invitation::with('template')->where('slug', $slug)->first();

            if ($previewed) {
                // Never counted as a guest open.
                return new InvitationResource($previewed);
            }
        }

        $invitation = Invitation::with('template')
            ->where('slug', $slug)
            ->publiclyVisible()
            ->first();

        if (! $invitation) {
            return $this->notFound();
        }

        $guest = $this->resolveGuest($invitation, $request);

        if (! $guest) {
            return $this->notFound();
        }

        // `view_count` is no longer incremented here: page loads (including
        // refreshes and link-preview crawlers) are not proof that a guest
        // actually opened the envelope. See `opened()`.
        return new InvitationResource($invitation);
    }

    /**
     * Beacon fired by the frontend when a guest actually opens the envelope.
     *
     * Crawlers and link previews never press the button, so this is the only
     * place that records an open.
     */
    public function opened(Request $request, string $slug, GuestOpenTracker $tracker): JsonResponse
    {
        $invitation = Invitation::where('slug', $slug)
            ->publiclyVisible()
            ->first();

        if (! $invitation) {
            return $this->notFound();
        }

        $token = $request->input('to');
        $guest = $invitation->guests()
            ->where('slug_code', is_string($token) ? $token : '')
            ->first();

        if (! $guest) {
            return response()->json([
                'message' => 'Tamu tidak ditemukan.',
            ], 404);
        }

        $tracker->markOpened($guest);

        return response()->json([
            'opened' => true,
            'first_opened_at' => $guest->first_opened_at?->toIso8601String(),
            'last_opened_at' => $guest->last_opened_at?->toIso8601String(),
            'open_count' => $guest->open_count,
        ]);
    }

    /**
     * Store a public RSVP for an invitation.
     *
     * The guest is identified by their share token (`to` = `guests.slug_code`),
     * never by the auto-increment `guest_id`, so a stranger cannot submit an
     * RSVP on behalf of another guest by guessing ids.
     */
    public function storeRsvp(Request $request, string $slug): JsonResponse
    {
        $invitation = Invitation::where('slug', $slug)
            ->publiclyVisible()
            ->first();

        if (! $invitation) {
            return $this->notFound();
        }

        $token = $request->input('to');

        $guest = $invitation->guests()
            ->where('slug_code', is_string($token) ? $token : '')
            ->first();

        // Missing, unknown, or foreign token: indistinguishable 404, so the
        // token space cannot be probed for valid values.
        if (! $guest) {
            return response()->json([
                'message' => 'Tamu tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'attendance' => ['required', 'in:hadir,tidak_hadir,ragu'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:20'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var Rsvp $rsvp */
        $rsvp = $invitation->rsvps()->updateOrCreate(
            ['guest_id' => $guest->id],
            [
                'name' => $validated['name'],
                'attendance' => $validated['attendance'],
                // Only meaningful when the guest is actually attending.
                'guests' => $validated['attendance'] === 'hadir' ? ($validated['guests'] ?? 1) : null,
                'message' => $validated['message'] ?? null,
            ]
        );

        $guest->update([
            'is_attending' => match ($rsvp->attendance) {
                'hadir' => true,
                'tidak_hadir' => false,
                default => null,
            },
        ]);

        // Notify the owner only for a genuinely new RSVP (not an update),
        // best-effort so a mail failure never breaks the guest request.
        if ($rsvp->wasRecentlyCreated) {
            try {
                $invitation->loadMissing('user');
                if ($invitation->user) {
                    Notification::send($invitation->user, new NewRsvpNotification($invitation, $rsvp));
                }
            } catch (\Throwable) {
                // Intentionally ignored.
            }
        }

        // 200 when an existing RSVP was updated, 201 when it was created.
        return response()->json([
            'message' => $rsvp->wasRecentlyCreated
                ? 'Terima kasih, RSVP Anda sudah tercatat.'
                : 'Jawaban Anda sudah diperbarui.',
            'updated' => ! $rsvp->wasRecentlyCreated,
        ], $rsvp->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * Show a guest by slug code within an invitation.
     */
    public function showGuest(string $slug, string $code): JsonResponse
    {
        $invitation = Invitation::where('slug', $slug)
            ->publiclyVisible()
            ->first();

        if (! $invitation) {
            return $this->notFound();
        }

        $guest = $invitation->guests()->where('slug_code', $code)->first();

        if (! $guest) {
            return response()->json([
                'message' => 'Tamu tidak ditemukan.',
            ], 404);
        }

        // Only expose what the public invitation needs; never leak
        // `invitation_id` or the row timestamps. The share token is what the
        // frontend sends back as `to` when submitting an RSVP.
        return response()->json([
            'guest' => [
                'id' => $guest->id,
                'name' => $guest->name,
                'slug_code' => $guest->slug_code,
                'is_attending' => $guest->is_attending,
            ],
        ]);
    }

    /**
     * Public guestbook: persisted RSVP wishes for an invitation.
     *
     * Only guests holding a valid share token may read it, matching the privacy
     * model of `show()`. Only safe columns are exposed.
     */
    public function showWishes(Request $request, string $slug): JsonResponse
    {
        $invitation = Invitation::where('slug', $slug)
            ->publiclyVisible()
            ->first();

        if (! $invitation) {
            return $this->notFound();
        }

        if (! $this->resolveGuest($invitation, $request)) {
            return $this->notFound();
        }

        $wishes = $invitation->rsvps()
            ->where('is_hidden', false)
            ->whereNotNull('message')
            ->where('message', '!=', '')
            ->latest()
            ->limit(100)
            ->get(['id', 'name', 'message', 'attendance'])
            ->map(fn (Rsvp $rsvp) => [
                'id' => $rsvp->id,
                'name' => $rsvp->name,
                'message' => $rsvp->message,
                'attendance' => $rsvp->attendance,
            ]);

        return response()->json([
            'wishes' => $wishes,
        ]);
    }

    private function resolveGuest(Invitation $invitation, Request $request)
    {
        $code = $request->query('to');

        if (! is_string($code) || $code === '') {
            return null;
        }

        return $invitation->guests()->where('slug_code', $code)->first();
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'message' => 'Undangan tidak ditemukan.',
        ], 404);
    }
}
