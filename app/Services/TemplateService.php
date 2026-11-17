<?php

namespace App\Services;

use App\Models\Template;
use App\Repositories\TemplateRepository;
use App\Support\MediaDisk;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class TemplateService
{
    public function __construct(
        protected TemplateRepository $templates,
        protected ImageUploadService $images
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
        // Refuse before touching storage: the FK on `invitations.template_id`
        // would reject the delete anyway, and the thumbnail file must survive.
        if ($template->invitations()->exists()) {
            throw ValidationException::withMessages([
                'template' => ['Template ini masih dipakai oleh undangan aktif dan tidak bisa dihapus.'],
            ]);
        }

        if ($template->thumbnail) {
            MediaDisk::forget($template->thumbnail);
            $template->thumbnail = null;
            $template->save();
        }

        return $this->templates->delete($template);
    }

    protected function storeThumbnail(Template $template, UploadedFile $file): string
    {
        // Same ordering as the cover upload: keep the old thumbnail until the
        // replacement is safely stored, because a remote upload can fail.
        $previous = $template->thumbnail;

        $path = $this->images->store($file, 'template-thumbnails', maxWidth: 1200, minWidth: 200);
        $template->thumbnail = $path;
        $template->save();

        if ($previous) {
            MediaDisk::forget($previous);
        }

        return $path;
    }
}
