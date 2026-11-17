# Feature: Media Storage on Cloudflare R2

Move uploaded images (invitation cover, gallery, template thumbnails) off the
local disk onto an S3-compatible bucket, defaulting to Cloudflare R2, while
keeping local disk storage as the default for development, tests and fresh
clones.

## Goal

Uploaded media currently lives in `storage/app/public` and is served through the
`public/storage` symlink. That couples every photo to the web server's own disk:
a redeploy on an ephemeral-disk host wipes customer photos, and backups have to
remember to include a hidden folder. The goal is to make the media disk a
configuration choice, so the same code runs on a laptop (`MEDIA_DISK=public`)
and against an R2 bucket (`MEDIA_DISK=r2`) without edits.

## Context & Motivation

- `ImageUploadService`, `InvitationService`, `TemplateService`,
  `PurgeExpiredData` and `ReprocessImages` all hard-code
  `Storage::disk('public')` (5 call sites + 2 in commands).
- `config/filesystems.php` already has an unused `s3` disk; no S3 driver package
  is installed.
- The public API (`InvitationResource`) returns **relative paths** for
  `cover_image` and `gallery`. The Astro frontend prefixes them with
  `${PUBLIC_API_URL}/storage/` (`src/lib/api.ts`, `assetUrl()`), and the Inertia
  dashboard does the same inline. Once media is remote, relative paths point at
  the wrong host.
- Egress, not storage, dominates cost for this workload: one invitation is
  ~1.5–3 MB (cover 1600 px + up to 12 gallery photos at 1200 px, all WebP q80)
  and is opened by hundreds of guests. R2 has no egress fee.
- Object names are already `Str::random(40).webp` and never mutate, so every
  object can be cached forever.

## Requirements

- [ ] `MEDIA_DISK` config (`config('filesystems.media_disk')`), default `public`,
      so nothing changes for existing installs.
- [ ] New `r2` disk (driver `s3`, region `auto`, explicit endpoint and public
      URL, `throw => true` so a failed upload surfaces instead of storing a path
      to a missing file).
- [ ] All upload/delete/reprocess code goes through one resolver instead of
      `Storage::disk('public')`.
- [ ] Uploads carry `Cache-Control: public, max-age=31536000, immutable` and
      `Content-Type: image/webp`.
- [ ] Every media value handed to a client is an absolute URL (public API,
      Inertia props for customer and admin pages).
- [ ] `media:sync` artisan command copies existing files from one disk to
      another so switching disks does not orphan old photos.
- [ ] Tests stay offline: `phpunit.xml` pins `MEDIA_DISK=public`, and
      `Storage::fake('public')` keeps working.

## API / Endpoints (if any)

No new endpoints. Existing shapes change value only:

| Field | Before | After |
|-------|--------|-------|
| `cover_image` | `invitations/covers/abc.webp` | `https://media.example.com/invitations/covers/abc.webp` |
| `gallery[]` | path | absolute URL |
| template `thumbnail` | path | absolute URL |

## Data Model Changes (if any)

None. The database keeps storing the same relative object path; only the
presentation layer turns it into a URL. Storing paths (not URLs) is what makes
the `media:sync` move between disks possible.

## Admin Panel Changes (if any)

- Admin template edit page renders `template.thumbnail` as a URL instead of
  prefixing `/storage/`.

## Definition of Done (acceptance criteria)

- [ ] With `MEDIA_DISK=public` (default) the app behaves exactly as before.
- [ ] With `MEDIA_DISK=r2`, cover/gallery/thumbnail uploads land in the bucket
      and the dashboard + public API return URLs on the bucket domain.
- [ ] Uploading a new cover deletes the previous object on whichever disk is
      active.
- [ ] `data:purge-expired` and `images:reprocess` work against a remote disk
      (no `path()` calls).
- [ ] `php artisan test` passes without network access and without R2
      credentials.
- [ ] Tests written and passing (`php artisan test`).

## Files / Areas Affected

- `config/filesystems.php` — `media_disk` key + `r2` disk.
- `app/Support/MediaDisk.php` (new) — disk name, disk instance, URL builder.
- `app/Services/ImageUploadService.php` — write through the resolver + cache headers.
- `app/Services/InvitationService.php` — delete through the resolver.
- `app/Services/TemplateService.php` — delete through the resolver.
- `app/Console/Commands/PurgeExpiredData.php` — delete through the resolver.
- `app/Console/Commands/ReprocessImages.php` — read by contents, not by path.
- `app/Console/Commands/SyncMedia.php` (new) — copy objects between disks.
- `app/Http/Resources/InvitationResource.php` — absolute media URLs.
- `app/Http/Controllers/Customer/InvitationController.php` — absolute media URLs.
- `app/Http/Controllers/Admin/TemplateController.php` — absolute thumbnail URL.
- `resources/js/pages/invitation/edit.tsx`, `resources/js/features/templates/template-card.tsx`,
  `resources/js/pages/admin/templates/edit.tsx` — render the URL as given.
- `phpunit.xml`, `.env.example` — pin the disk, document the variables.

## Open Questions

- Custom domain for the bucket (planned: a `media*` subdomain on the existing
  Cloudflare zone) — bucket creation and token generation stay manual, done by
  the operator. Code only needs `R2_*` values in `.env`.
