<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\InvitationResource;
use App\Models\Invitation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerInvitationController extends Controller
{
    /**
     * Show the invitation owned by the authenticated user.
     */
    public function show(Request $request): JsonResponse
    {
        $invitation = $request->user()
            ->invitations()
            ->with('template')
            ->first();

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

        if ($request->user()->invitations()->exists()) {
            throw ValidationException::withMessages([
                'template_id' => ['Anda hanya diperbolehkan memiliki satu undangan.'],
            ]);
        }

        $invitation = $request->user()->invitations()->create([
            'template_id' => $validated['template_id'],
            'slug' => $this->generateSlug($validated['groom_name'], $validated['bride_name']),
            'groom_name' => $validated['groom_name'],
            'bride_name' => $validated['bride_name'],
        ]);

        return response()->json([
            'invitation' => new InvitationResource($invitation->load('template')),
        ], 201);
    }

    /**
     * Update an invitation owned by the authenticated user.
     */
    public function update(Request $request): JsonResponse
    {
        $invitation = $request->user()->invitations()->first();

        if (! $invitation) {
            return response()->json([
                'message' => 'Undangan tidak ditemukan.',
            ], 404);
        }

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

        $invitation->update($validated);

        return response()->json([
            'invitation' => new InvitationResource($invitation->load('template')),
        ]);
    }

    /**
     * Upload a cover image for the invitation.
     */
    public function uploadCover(Request $request): JsonResponse
    {
        $invitation = $request->user()->invitations()->first();

        if (! $invitation) {
            return response()->json([
                'message' => 'Undangan tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'cover' => ['required', 'image', 'max:5120'],
        ]);

        $path = $request->file('cover')->store('invitations/covers', 'public');
        $invitation->cover_image = $path;
        $invitation->save();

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
        $invitation = $request->user()->invitations()->first();

        if (! $invitation) {
            return response()->json([
                'message' => 'Undangan tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'gallery' => ['required', 'array'],
            'gallery.*' => ['required', 'image', 'max:5120'],
        ]);

        $paths = [];
        foreach ($request->file('gallery') as $file) {
            $paths[] = $file->store('invitations/gallery', 'public');
        }

        $gallery = $invitation->gallery ?? [];
        $invitation->gallery = array_merge($gallery, $paths);
        $invitation->save();

        return response()->json([
            'message' => 'Galeri berhasil diunggah.',
            'gallery' => $invitation->gallery,
        ]);
    }

    /**
     * Generate a unique slug from groom and bride names.
     */
    protected function generateSlug(string $groomName, string $brideName): string
    {
        $base = Str::slug($groomName.'-'.$brideName);

        do {
            $slug = $base.'-'.Str::random(4);
        } while (Invitation::where('slug', $slug)->exists());

        return $slug;
    }
}
