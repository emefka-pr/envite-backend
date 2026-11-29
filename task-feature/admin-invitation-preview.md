# Feature: Admin Invitation Preview

Admin dapat membuka tampilan undangan persis seperti tamu dari halaman Invitation Detail, memakai signed preview token — termasuk untuk invitation yang masih draft.

## Goal

Admin bisa memverifikasi tampilan undangan (template, cover, galeri, story, dll. di Astro frontend) tanpa perlu token tamu (`?to=`) dan tanpa perlu mengakses draft milik customer.

## Context & Motivation

Admin sudah bisa melihat isi invitation (data) di `/admin/invitations/{id}`, tetapi tidak bisa melihat tampilannya seperti tamu. Endpoint publik `GET /api/invitations/{slug}` memerlukan token tamu valid atau signed preview token. Signed preview token saat ini hanya dibuat untuk dashboard customer (`DashboardRepository::draftPreviewUrl()`).

## Requirements

- [ ] `Admin\InvitationController::show()` mengirim `draft_preview_url` = `{frontend_url}/{slug}?preview={PreviewToken}` (token HMAC bertanda tangan, berlaku 60 menit, tidak menghitung open).
- [ ] Tombol "Preview Undangan" di halaman `admin/invitations/show` membuka `draft_preview_url` di tab baru (`target="_blank"`, `rel="noopener noreferrer"`), mengikuti pola tombol "Preview Undangan" di dashboard customer.
- [ ] Tombol ditampilkan untuk invitation published maupun draft.
- [ ] Type `AdminInvitationDetail` diperluas dengan `draft_preview_url`.
- [ ] Tidak ada endpoint/route baru; tidak ada perubahan middleware; tidak ada perubahan pada API publik.

## API / Endpoints (if any)

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| GET | `/admin/invitations/{invitation}` | auth + `role.admin` | Prop `invitation` bertambah `draft_preview_url` (read-only) |
| GET | `/api/invitations/{slug}?preview=...` | none (signed token) | Sudah ada; tidak berubah |

## Data Model Changes (if any)

Tidak ada perubahan data model / migrasi.

## Admin Panel Changes (if any)

- `app/Http/Controllers/Admin/InvitationController.php` (`show`): tambah `draft_preview_url` ke payload Inertia `invitation`, dibangun dari `config('app.frontend_url')` + `App\Support\PreviewToken::make($slug)`.
- `resources/js/types/index.ts`: tambah `draft_preview_url?: string | null` ke `AdminInvitationDetail`.
- `resources/js/pages/admin/invitations/show.tsx`: tombol "Preview Undangan" (ikon `Eye`) di card "Informasi Undangan".

## Definition of Done (acceptance criteria)

- [ ] Admin membuka `/admin/invitations/{id}` dan tombol "Preview Undangan" membuka tampilan undangan di tab baru.
- [ ] Preview bekerja untuk invitation draft (belum publish) dan published.
- [ ] Membuka preview tidak menambah `view_count` invitation.
- [ ] Customer tetap tidak bisa mengakses halaman admin (403).
- [ ] Tests written and passing (`php artisan test`)

## Files / Areas Affected

- `app/Http/Controllers/Admin/InvitationController.php`
- `resources/js/types/index.ts`
- `resources/js/pages/admin/invitations/show.tsx`
- `tests/Feature/Admin/AdminPanelTest.php`

## Open Questions

- Tidak ada.
