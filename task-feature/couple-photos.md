# Feature: Couple Photos (Foto Mempelai Pria & Wanita)

Upload foto terpisah untuk mempelai pria dan wanita, ditampilkan di section pasangan pada setiap template undangan.

## Goal

Customer dapat mengunggah foto mempelai pria dan foto mempelai wanita secara terpisah, dan foto tersebut tampil di section "Kedua Mempelai" pada undangan publik (Astro frontend), bukan sekadar inisial.

## Context & Motivation

Saat ini `invitations` hanya memiliki `cover_image` dan `gallery` (JSON). Tidak ada kolom untuk foto individual mempelai. Frontend Astro sudah siap untuk menerima `photo` per orang (`CoupleSection.tsx` `buildPerson(..., photo, ...)`) tetapi backend tidak pernah mengirimnya, sehingga selalu fallback ke inisial nama. Fitur ini melengkapi media yang sudah ada (cover 1600px, gallery 1200px) dengan dua foto portrait 1200px.

## Requirements

- [ ] Kolom `groom_photo` dan `bride_photo` (nullable, path relasi disk media) pada `invitations`.
- [ ] Customer bisa upload, ganti, dan hapus foto pria & wanita secara terpisah; upload baru menghapus file lama.
- [ ] Validasi upload sama seperti cover/gallery: `image|max:5120`, min 400px, max 40MP, normalisasi WebP quality 80, strip EXIF.
- [ ] Public API mengekspos `groom_photo` / `bride_photo` sebagai URL absolut (atau `null`).
- [ ] Dashboard customer menampilkan 2 uploader foto mempelai di section Media.
- [ ] Admin detail menampilkan foto mempelai.
- [ ] Frontend Astro `CoupleSection` memakai URL foto asli, fallback inisial tetap bila kosong.

## API / Endpoints (if any)

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| POST | `/invitation/groom-photo` | customer | field `groom_photo` (image, max 5MB) |
| DELETE | `/invitation/groom-photo` | customer | hapus file + kolom |
| POST | `/invitation/bride-photo` | customer | field `bride_photo` (image, max 5MB) |
| DELETE | `/invitation/bride-photo` | customer | hapus file + kolom |
| GET | `/api/invitations/{slug}` | none (published) | kini menyertakan `groom_photo`, `bride_photo` |

## Data Model Changes (if any)

- New column(s): `invitations.groom_photo` nullable string, `invitations.bride_photo` nullable string.
- New model(s): tidak ada.
- New migration: `add_couple_photos_to_invitations_table`.

## Admin Panel Changes (if any)

- Detail undangan admin (`admin/invitations/{id}`) menampilkan foto pria & wanita di section Media (read-only, path mentah + `media_base_url`).

## Definition of Done (acceptance criteria)

- [ ] Upload foto pria/wanita tersimpan sebagai WebP di `invitations/couple/`, file lama terhapus.
- [ ] Hapus foto mengosongkan kolom dan menghapus file.
- [ ] Customer lain tidak bisa mengubah foto undangan milik customer lain (ownership via `findByUser`).
- [ ] `GET /api/invitations/{slug}` mengembalikan URL foto untuk undangan published.
- [ ] Dashboard customer punya uploader pria & wanita dengan preview + progress sama seperti cover.
- [ ] Frontend Astro menampilkan foto di `CoupleSection` (bukan inisial) bila ada.
- [ ] Tests written and passing (`php artisan test`).

## Files / Areas Affected

- `app/Models/Invitation.php`
- `app/Http/Resources/InvitationResource.php`
- `app/Services/InvitationService.php`
- `app/Http/Controllers/Customer/InvitationController.php`
- `app/Http/Controllers/Admin/InvitationController.php`
- `app/Http/Requests/Customer/UploadGroomPhotoRequest.php`, `UploadBridePhotoRequest.php`
- `routes/web.php`
- `resources/js/features/invitation/*`, `resources/js/pages/invitation/edit.tsx`, `resources/js/pages/admin/invitations/show.tsx`, `resources/js/types/index.ts`
- Frontend (repo terpisah): `src/lib/api.ts`, `src/components/sections/CoupleSection.tsx`

## Open Questions

- Tidak ada. Diputuskan: dua kolom terpisah (bukan JSON), ukuran 1200px, field name = nama kolom.
