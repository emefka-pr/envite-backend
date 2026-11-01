<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\UpdateInvitationRequest;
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
    public function update(UpdateInvitationRequest $request): JsonResponse
    {
        try {
            $invitation = $this->invitationService->updateForUser($request->user(), $request->validated());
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

    /**
     * Remove the cover image from the invitation.
     */
    public function deleteCover(Request $request): JsonResponse
    {
        try {
            $this->invitationService->deleteCover($request->user());
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Undangan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Cover berhasil dihapus.',
        ]);
    }

    /**
     * Remove one photo from the invitation gallery.
     */
    public function destroyGallery(Request $request, string $path): JsonResponse
    {
        try {
            $this->invitationService->deleteGalleryImage($request->user(), $path);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Foto tidak ditemukan pada galeri undangan ini.',
            ], 404);
        }

        return response()->json([
            'message' => 'Foto berhasil dihapus.',
        ]);
    }
}
