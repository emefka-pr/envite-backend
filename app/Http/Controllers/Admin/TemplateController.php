<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTemplateRequest;
use App\Http\Requests\Admin\UpdateTemplateRequest;
use App\Services\TemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TemplateController extends Controller
{
    public function __construct(
        protected TemplateService $templateService
    ) {}

    public function index(): Response
    {
        return Inertia::render('admin/templates', [
            'templates' => $this->templateService->list(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/templates/create');
    }

    public function store(StoreTemplateRequest $request): RedirectResponse
    {
        $this->templateService->create(
            $request->validated(),
            $request->file('thumbnail'),
        );

        return redirect()->route('admin.templates.index')
            ->with('success', 'Template created successfully.');
    }

    public function edit(int $id): Response
    {
        $template = $this->templateService->find($id);

        abort_unless($template !== null, 404);

        return Inertia::render('admin/templates/edit', [
            'template' => [
                'id' => $template->id,
                'name' => $template->name,
                'slug' => $template->slug,
                'component_slug' => $template->component_slug,
                'preview_url' => $template->preview_url,
                'category' => $template->category,
                'is_premium' => $template->is_premium,
                'price' => $template->price,
                'status' => $template->status,
                'thumbnail' => $template->thumbnail,
            ],
        ]);
    }

    public function update(UpdateTemplateRequest $request, int $id): RedirectResponse
    {
        $template = $this->templateService->find($id);

        abort_unless($template !== null, 404);

        $this->templateService->update(
            $template,
            $request->validated(),
            $request->file('thumbnail'),
        );

        return redirect()->route('admin.templates.index')
            ->with('success', 'Template updated successfully.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $template = $this->templateService->find($id);

        abort_unless($template !== null, 404);

        try {
            $this->templateService->delete($template);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('admin.templates.index')
            ->with('success', 'Template deleted successfully.');
    }
}
