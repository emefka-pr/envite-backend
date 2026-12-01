<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTemplateTierRequest;
use App\Http\Requests\Admin\UpdateTemplateTierRequest;
use App\Services\AuditLogService;
use App\Services\TemplateTierService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TemplateTierController extends Controller
{
    public function __construct(
        protected TemplateTierService $tierService,
        protected AuditLogService $auditLogs
    ) {}

    public function index(): Response
    {
        return Inertia::render('admin/tiers', [
            'tiers' => $this->tierService->list(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/tiers/create');
    }

    public function store(StoreTemplateTierRequest $request): RedirectResponse
    {
        $tier = $this->tierService->create($request->validated());
        $this->auditLogs->record(
            $request->user(),
            'template_tier.created',
            $tier,
            null,
            ['name' => $tier->name, 'slug' => $tier->slug, 'level' => $tier->level, 'price' => $tier->price],
            $request
        );

        return redirect()->route('admin.tiers.index')
            ->with('success', 'Tier created successfully.');
    }

    public function edit(int $id): Response
    {
        $tier = $this->tierService->find($id);

        abort_unless($tier !== null, 404);

        return Inertia::render('admin/tiers/edit', [
            'tier' => [
                'id' => $tier->id,
                'name' => $tier->name,
                'slug' => $tier->slug,
                'level' => $tier->level,
                'price' => $tier->price,
                'description' => $tier->description,
                'is_active' => $tier->is_active,
            ],
        ]);
    }

    public function update(UpdateTemplateTierRequest $request, int $id): RedirectResponse
    {
        $tier = $this->tierService->find($id);

        abort_unless($tier !== null, 404);

        $old = ['name' => $tier->name, 'slug' => $tier->slug, 'level' => $tier->level, 'price' => $tier->price];
        $this->tierService->update($tier, $request->validated());
        $this->auditLogs->record(
            $request->user(),
            'template_tier.updated',
            $tier->refresh(),
            $old,
            ['name' => $tier->name, 'slug' => $tier->slug, 'level' => $tier->level, 'price' => $tier->price],
            $request
        );

        return redirect()->route('admin.tiers.index')
            ->with('success', 'Tier updated successfully.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $tier = $this->tierService->find($id);

        abort_unless($tier !== null, 404);

        $snapshot = ['id' => $tier->id, 'name' => $tier->name, 'slug' => $tier->slug, 'level' => $tier->level];
        try {
            $this->tierService->delete($tier);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        $this->auditLogs->record(request()->user(), 'template_tier.deleted', null, $snapshot, null, request());

        return redirect()->route('admin.tiers.index')
            ->with('success', 'Tier deleted successfully.');
    }
}
