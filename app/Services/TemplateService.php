<?php

namespace App\Services;

use App\Models\Template;
use App\Repositories\TemplateRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class TemplateService
{
    public function __construct(
        protected TemplateRepository $templates
    ) {}

    public function list(int $perPage = 10)
    {
        return $this->templates->paginate($perPage);
    }

    public function find(int $id): ?Template
    {
        return $this->templates->find($id);
    }

    public function create(array $data, ?UploadedFile $thumbnail = null): Template
    {
        $template = $this->templates->create($data);

        if ($thumbnail) {
            $this->storeThumbnail($template, $thumbnail);
        }

        return $template->refresh();
    }

    public function update(Template $template, array $data, ?UploadedFile $thumbnail = null): Template
    {
        $this->templates->update($template, $data);

        if ($thumbnail) {
            $this->storeThumbnail($template, $thumbnail);
        }

        return $template->refresh();
    }

    public function delete(Template $template): bool
    {
        if ($template->thumbnail) {
            Storage::disk('public')->delete($template->thumbnail);
            $template->thumbnail = null;
            $template->save();
        }

        return $this->templates->delete($template);
    }

    protected function storeThumbnail(Template $template, UploadedFile $file): string
    {
        if ($template->thumbnail) {
            Storage::disk('public')->delete($template->thumbnail);
        }

        $path = $file->store('template-thumbnails', 'public');
        $template->thumbnail = $path;
        $template->save();

        return $path;
    }
}
