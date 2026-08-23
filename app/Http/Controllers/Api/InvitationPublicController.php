<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\InvitationResource;
use App\Models\Invitation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvitationPublicController extends Controller
{
    /**
     * Show a published invitation by slug.
     */
    public function show(string $slug): InvitationResource|JsonResponse
    {
        $invitation = Invitation::with('template')
            ->where('slug', $slug)
            ->where('is_published', true)
            ->first();

        if (! $invitation) {
            return response()->json([
                'message' => 'Undangan tidak ditemukan.',
            ], 404);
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
            ->where('is_published', true)
            ->first();

        if (! $invitation) {
            return response()->json([
                'message' => 'Undangan tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'attendance' => ['required', 'in:hadir,tidak_hadir,ragu'],
            'message' => ['nullable', 'string', 'max:1000'],
            'guest_id' => ['nullable', 'exists:guests,id'],
        ]);

        $invitation->rsvps()->create([
            'guest_id' => $validated['guest_id'] ?? null,
            'name' => $validated['name'],
            'attendance' => $validated['attendance'],
            'message' => $validated['message'] ?? null,
        ]);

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
            ->where('is_published', true)
            ->first();

        if (! $invitation) {
            return response()->json([
                'message' => 'Undangan tidak ditemukan.',
            ], 404);
        }

        $guest = $invitation->guests()->where('slug_code', $code)->first();

        if (! $guest) {
            return response()->json([
                'message' => 'Tamu tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'guest' => $guest,
        ]);
    }
}
