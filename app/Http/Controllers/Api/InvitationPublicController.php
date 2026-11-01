<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\InvitationResource;
use App\Models\Invitation;
use App\Models\Rsvp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvitationPublicController extends Controller
{
    /**
     * Show a published invitation by slug.
     *
     * Access is restricted to guests holding a valid share token (?to=code).
     */
    public function show(Request $request, string $slug): InvitationResource|JsonResponse
    {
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

        $invitation->increment('view_count');

        return new InvitationResource($invitation);
    }

    /**
     * Store a public RSVP for an invitation.
     */
    public function storeRsvp(Request $request, string $slug): JsonResponse
    {
        $invitation = Invitation::where('slug', $slug)
            ->publiclyVisible()
            ->first();

        if (! $invitation) {
            return $this->notFound();
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'attendance' => ['required', 'in:hadir,tidak_hadir,ragu'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:20'],
            'message' => ['nullable', 'string', 'max:1000'],
            'guest_id' => ['nullable', 'integer'],
        ]);

        $guest = null;

        if (! empty($validated['guest_id'])) {
            $guest = $invitation->guests()->find($validated['guest_id']);

            if (! $guest) {
                return response()->json([
                    'message' => 'Tamu tidak ditemukan.',
                ], 422);
            }
        }

        /** @var Rsvp $rsvp */
        $rsvp = $invitation->rsvps()->create([
            'guest_id' => $guest?->id,
            'name' => $validated['name'],
            'attendance' => $validated['attendance'],
            // Only meaningful when the guest is actually attending.
            'guests' => $validated['attendance'] === 'hadir' ? ($validated['guests'] ?? 1) : null,
            'message' => $validated['message'] ?? null,
        ]);

        if ($guest) {
            $guest->update([
                'is_attending' => match ($rsvp->attendance) {
                    'hadir' => true,
                    'tidak_hadir' => false,
                    default => null,
                },
            ]);
        }

        return response()->json([
            'message' => 'Terima kasih, RSVP Anda sudah tercatat.',
        ], 201);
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
        // `invitation_id` or the row timestamps. `id` is kept because the
        // frontend sends it back as `guest_id` when submitting an RSVP.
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
