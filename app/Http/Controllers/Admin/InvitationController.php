<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SetInvitationPublishRequest;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    public function __construct(
        protected InvitationService $invitationService
    ) {}

    public function index(): Response
    {
        $published = $this->publishedFilter();

        $paginator = $this->invitationService->listForAdmin($published)
            ->through(fn ($invitation) => [
                'id' => $invitation->id,
                'groom_name' => $invitation->groom_name,
                'bride_name' => $invitation->bride_name,
                'customer_name' => $invitation->user?->name,
                'template_name' => $invitation->template?->name,
                'is_published' => $invitation->is_published,
                'view_count' => $invitation->view_count,
                'expired_at' => $invitation->expired_at?->format('Y-m-d'),
            ]);

        return Inertia::render('admin/invitations', [
            'invitations' => $paginator,
            'filter' => $published,
        ]);
    }

    public function setPublish(SetInvitationPublishRequest $request, int $id): RedirectResponse
    {
        $invitation = $this->invitationService->findForAdmin($id);

        abort_unless($invitation !== null, 404);

        $this->invitationService->setPublished($invitation, $request->boolean('is_published'));

        return back()->with('success', 'Invitation status updated.');
    }

    protected function publishedFilter(): ?bool
    {
        $filter = request()->query('published');

        return match ($filter) {
            '1', 'published' => true,
            '0', 'draft' => false,
            default => null,
        };
    }
}
