<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreInvitationRequest;
use App\Http\Requests\Customer\UpdateInvitationRequest;
use App\Http\Requests\Customer\UploadCoverRequest;
use App\Http\Requests\Customer\UploadGalleryRequest;
use App\Repositories\TemplateRepository;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    public function __construct(
        protected InvitationService $invitationService,
        protected TemplateRepository $templateRepository
    ) {}

    public function create(): Response
    {
        return Inertia::render('invitation/create', [
            'invitation' => $this->invitationService->getForUser(auth()->user()),
            'templates' => $this->templateRepository->getActive(),
        ]);
    }

    public function store(StoreInvitationRequest $request): RedirectResponse
    {
        $invitation = $this->invitationService->createForUser($request->user(), $request->validated());

        return redirect()->route('dashboard')
            ->with('success', 'Invitation created successfully.');
    }

    public function edit(): Response
    {
        $invitation = $this->invitationService->getForUser(auth()->user());

        abort_unless($invitation !== null, 404, 'Invitation not found.');

        return Inertia::render('invitation/edit', [
            'invitation' => [
                'groom_name' => $invitation->groom_name,
                'bride_name' => $invitation->bride_name,
                'groom_nickname' => $invitation->groom_nickname,
                'bride_nickname' => $invitation->bride_nickname,
                'akad_date' => $invitation->akad_date?->format('Y-m-d\TH:i'),
                'akad_location' => $invitation->akad_location,
                'resepsi_date' => $invitation->resepsi_date?->format('Y-m-d\TH:i'),
                'resepsi_location' => $invitation->resepsi_location,
                'location_map_url' => $invitation->location_map_url,
                'story' => $invitation->story,
                'music_url' => $invitation->music_url,
                'cover_image' => $invitation->cover_image,
                'gallery' => $invitation->gallery ?? [],
            ],
        ]);
    }

    public function update(UpdateInvitationRequest $request): RedirectResponse
    {
        $this->invitationService->updateForUser($request->user(), $request->validated());

        return back()->with('success', 'Invitation updated successfully.');
    }

    public function uploadCover(UploadCoverRequest $request): RedirectResponse
    {
        $this->invitationService->uploadCover($request->user(), $request->file('cover'));

        return back()->with('success', 'Cover uploaded successfully.');
    }

    public function uploadGallery(UploadGalleryRequest $request): RedirectResponse
    {
        $this->invitationService->uploadGallery($request->user(), $request->file('gallery'));

        return back()->with('success', 'Gallery uploaded successfully.');
    }
}
