<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ImportGuestsRequest;
use App\Http\Requests\Customer\StoreGuestRequest;
use App\Models\Guest;
use App\Services\CsvExportService;
use App\Services\GuestService;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class GuestController extends Controller
{
    public function __construct(
        protected GuestService $guestService,
        protected InvitationService $invitationService,
        protected CsvExportService $csv
    ) {}

    public function index(): InertiaResponse
    {
        $invitation = $this->invitationService->getForUser(auth()->user());

        abort_unless($invitation !== null, 404, 'Invitation not found.');

        $frontendUrl = rtrim((string) config('app.frontend_url'), '/');

        $guests = $this->guestService->listForUser(auth()->user())
            ->map(fn (Guest $guest) => [
                'id' => $guest->id,
                'name' => $guest->name,
                'phone' => $guest->phone,
                'max_pax' => $guest->max_pax,
                'is_attending' => $guest->is_attending,
                'first_opened_at' => $guest->first_opened_at?->format('Y-m-d H:i'),
                'open_count' => $guest->open_count ?? 0,
                'has_opened' => $guest->first_opened_at !== null,
                'share_link' => "{$frontendUrl}/{$invitation->slug}?to={$guest->slug_code}",
            ]);

        return Inertia::render('invitation/guests', [
            'invitation' => [
                'slug' => $invitation->slug,
                'groom_name' => $invitation->groom_name,
                'bride_name' => $invitation->bride_name,
                'is_published' => $invitation->is_published,
                'whatsapp_template' => $invitation->whatsapp_template,
            ],
            'guests' => $guests,
            'frontend_url' => $frontendUrl,
        ]);
    }

    public function import(ImportGuestsRequest $request): RedirectResponse
    {
        $result = $this->guestService->importForUser($request->user(), $request->validated()['rows']);

        return back()->with('success', sprintf(
            '%d tamu ditambahkan, %d dilewati (duplikat/kosong).',
            $result['created'],
            $result['skipped'],
        ));
    }

    public function store(StoreGuestRequest $request): RedirectResponse
    {
        $this->guestService->createForUser($request->user(), $request->validated());

        return back()->with('success', 'Guest added successfully.');
    }

    public function destroy(Guest $guest): RedirectResponse
    {
        try {
            $this->guestService->deleteForUser(auth()->user(), $guest->id);
        } catch (ValidationException $e) {
            abort(404, 'Guest not found.');
        }

        return back()->with('success', 'Guest deleted successfully.');
    }

    public function export(): Response
    {
        $invitation = $this->invitationService->getForUser(auth()->user());

        abort_unless($invitation !== null, 404, 'Invitation not found.');

        return $this->csv->guestsForUser(auth()->user(), $invitation);
    }
}
