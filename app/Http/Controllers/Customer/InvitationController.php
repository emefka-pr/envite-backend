<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\SetInvitationPublishRequest;
use App\Http\Requests\Customer\StoreInvitationRequest;
use App\Http\Requests\Customer\UpdateInvitationRequest;
use App\Http\Requests\Customer\UploadBridePhotoRequest;
use App\Http\Requests\Customer\UploadCoverRequest;
use App\Http\Requests\Customer\UploadGalleryRequest;
use App\Http\Requests\Customer\UploadGiftQrisRequest;
use App\Http\Requests\Customer\UploadGroomPhotoRequest;
use App\Repositories\TemplateRepository;
use App\Services\InvitationService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    public function __construct(
        protected InvitationService $invitationService,
        protected TemplateRepository $templateRepository,
        protected OrderService $orderService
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
                'groom_parents' => $invitation->groom_parents,
                'bride_parents' => $invitation->bride_parents,
                'akad_date' => $invitation->akad_date?->format('Y-m-d\TH:i'),
                'akad_location' => $invitation->akad_location,
                'resepsi_date' => $invitation->resepsi_date?->format('Y-m-d\TH:i'),
                'resepsi_location' => $invitation->resepsi_location,
                'venue_name' => $invitation->venue_name,
                'location_map_url' => $invitation->location_map_url,
                'story' => $invitation->story,
                'music_url' => $invitation->music_url,
                'timezone' => $invitation->timezone ?: config('app.timezone'),
                'gift_accounts' => $invitation->gift_accounts ?? [],
                'gift_address' => $invitation->gift_address,
                'gift_qris_image' => $invitation->gift_qris_image,
                'cover_image' => $invitation->cover_image,
                'groom_photo' => $invitation->groom_photo,
                'bride_photo' => $invitation->bride_photo,
                'gallery' => $invitation->gallery ?? [],
                'is_published' => $invitation->is_published,
                'expired_at' => $invitation->expired_at?->format('Y-m-d'),
                'template' => $invitation->template ? [
                    'id' => $invitation->template->id,
                    'name' => $invitation->template->name,
                    'thumbnail' => $invitation->template->thumbnail,
                    'tier' => $invitation->template->tier ? [
                        'id' => $invitation->template->tier->id,
                        'name' => $invitation->template->tier->name,
                        'slug' => $invitation->template->tier->slug,
                        'level' => $invitation->template->tier->level,
                        'price' => $invitation->template->tier->price,
                    ] : null,
                ] : null,
                'requires_payment' => $invitation->template?->requiresPayment()
                    && ! $this->orderService->isPaidForCurrentTemplate($invitation),
            ],
            'templates' => $this->templateRepository->getActive(),
            'order' => ($order = $this->orderService->latestForInvitation($invitation)) ? [
                'id' => $order->id,
                'status' => $order->status,
                'amount' => $order->amount,
                'paid_at' => $order->paid_at?->format('Y-m-d H:i'),
            ] : null,
        ]);
    }

    public function update(UpdateInvitationRequest $request): RedirectResponse
    {
        $this->invitationService->updateForUser($request->user(), $request->validated());

        return back()->with('success', 'Invitation updated successfully.');
    }

    public function setPublish(SetInvitationPublishRequest $request): RedirectResponse
    {
        $invitation = $this->invitationService->setPublishedForUser(
            $request->user(),
            $request->boolean('is_published')
        );

        return back()->with(
            'success',
            $invitation->is_published ? 'Invitation published.' : 'Invitation unpublished.'
        );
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

    public function deleteCover(): RedirectResponse
    {
        $this->invitationService->deleteCover(request()->user());

        return back()->with('success', 'Cover removed.');
    }

    public function uploadGroomPhoto(UploadGroomPhotoRequest $request): RedirectResponse
    {
        $this->invitationService->uploadGroomPhoto($request->user(), $request->file('groom_photo'));

        return back()->with('success', 'Foto mempelai pria uploaded successfully.');
    }

    public function uploadBridePhoto(UploadBridePhotoRequest $request): RedirectResponse
    {
        $this->invitationService->uploadBridePhoto($request->user(), $request->file('bride_photo'));

        return back()->with('success', 'Foto mempelai wanita uploaded successfully.');
    }

    public function deleteGroomPhoto(): RedirectResponse
    {
        $this->invitationService->deleteGroomPhoto(request()->user());

        return back()->with('success', 'Foto mempelai pria removed.');
    }

    public function deleteBridePhoto(): RedirectResponse
    {
        $this->invitationService->deleteBridePhoto(request()->user());

        return back()->with('success', 'Foto mempelai wanita removed.');
    }

    public function destroyGallery(string $path): RedirectResponse
    {
        try {
            $this->invitationService->deleteGalleryImage(request()->user(), $path);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Photo removed.');
    }

    public function uploadGiftQris(UploadGiftQrisRequest $request): RedirectResponse
    {
        $this->invitationService->uploadGiftQris($request->user(), $request->file('qris'));

        return back()->with('success', 'QRIS uploaded successfully.');
    }

    public function deleteGiftQris(): RedirectResponse
    {
        $this->invitationService->deleteGiftQris(request()->user());

        return back()->with('success', 'QRIS removed.');
    }
}
