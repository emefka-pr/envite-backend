<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\InvitationResource;
use App\Services\InvitationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CustomerInvitationController extends Controller
{
    public function __construct(
        protected InvitationService $invitationService
    ) {}

    /**
     * Show the invitation owned by the authenticated user.
     */
    public function show(Request $request): JsonResponse
    {
        $invitation = $this->invitationService->getForUser($request->user());

        if (! $invitation) {
            return response()->json([
                'message' => 'Anda belum memiliki undangan.',
            ], 404);
        }

        return response()->json([
            'invitation' => new InvitationResource($invitation),
        ]);
    }

    /**
     * Create a new invitation for the authenticated user.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'template_id' => [
                'required',
                'exists:templates,id',
                'exists:App\Models\Template,id,status,active',
            ],
            'groom_name' => ['required', 'string', 'max:255'],
            'bride_name' => ['required', 'string', 'max:255'],
        ]);

        $invitation = $this->invitationService->createForUser($request->user(), $validated);

        return response()->json([
            'invitation' => new InvitationResource($invitation->load('template')),
        ], 201);
    }

    /**
     * Update an invitation owned by the authenticated user.
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'template_id' => ['nullable', 'exists:templates,id', 'exists:App\Models\Template,id,status,active'],
            'groom_name' => ['nullable', 'string', 'max:255'],
            'bride_name' => ['nullable', 'string', 'max:255'],
            'groom_nickname' => ['nullable', 'string', 'max:255'],
            'bride_nickname' => ['nullable', 'string', 'max:255'],
            'akad_date' => ['nullable', 'date'],
            'akad_location' => ['nullable', 'string', 'max:1000'],
            'resepsi_date' => ['nullable', 'date'],
            'resepsi_location' => ['nullable', 'string', 'max:1000'],
            'location_map_url' => ['nullable', 'url'],
            'story' => ['nullable', 'string'],
            'music_url' => ['nullable', 'url'],
        ]);

        try {
            $invitation = $this->invitationService->updateForUser($request->user(), $validated);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Undangan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'invitation' => new InvitationResource($invitation->load('template')),
        ]);
    }

    /**
     * Upload a cover image for the invitation.
     */
    public function uploadCover(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'cover' => ['required', 'image', 'max:5120'],
        ]);

        try {
            $path = $this->invitationService->uploadCover($request->user(), $validated['cover']);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Undangan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Cover berhasil diunggah.',
            'cover_image' => $path,
        ]);
    }

    /**
     * Upload multiple gallery images for the invitation.
     */
    public function uploadGallery(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'gallery' => ['required', 'array'],
            'gallery.*' => ['required', 'image', 'max:5120'],
        ]);

        try {
            $gallery = $this->invitationService->uploadGallery($request->user(), $validated['gallery']);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Undangan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Galeri berhasil diunggah.',
            'gallery' => $gallery,
        ]);
    }
}
