# Feature: Admin Invitation Content Detail

Admin bisa melihat isi invitation milik customer di halaman Invitation Detail (`/admin/invitations/{id}`), versi view-only dari form `invitation/edit`.

## Goal

Admin dapat memverifikasi isi invitation customer (nama/panggilan mempelai, orang tua, tanggal & lokasi acara, venue, story, musik, gift, cover & galeri) tanpa perlu login sebagai customer tersebut.

## Context & Motivation

Halaman detail admin saat ini hanya menampilkan ringkasan (customer, template, slug, jumlah tamu, views, masa berlaku) dan daftar RSVP. Field-field isi invitation yang dikirim `Customer\InvitationController::edit()` tidak tersedia untuk admin, sehingga admin tidak bisa mengecek konten undangan milik customer.

## Requirements

- [ ] Halaman `admin/invitations/show` menampilkan field isi invitation dari prop `invitation`: `groom_nickname`, `bride_nickname`, `groom_parents`, `bride_parents`, `akad_date`, `akad_location`, `resepsi_date`, `resepsi_location`, `venue_name`, `location_map_url`, `story`, `music_url`, `timezone`, `gift_accounts`, `gift_address`, `cover_image` (URL absolut), `gallery` (URL absolut).
- [ ] Format tanggal akad/resepsi diserialisasi sebagai ISO 8601 dengan offset timezone invitation (selaras dengan `InvitationResource`), diformat ramah dibaca di frontend.
- [ ] Cover & galeri ditampilkan sebagai thumbnail (klik untuk buka ukuran penuh), dikirim sebagai URL absolut via `MediaDisk`.
- [ ] `location_map_url` & `music_url` ditampilkan sebagai link yang bisa diklik.
- [ ] `gift_accounts` (maks. 4) ditampilkan sebagai daftar (label, nama bank/e-wallet, nomor rekening, atas nama); `gift_address` ditampilkan sebagai teks.
- [ ] Nilai kosong ditampilkan sebagai `—` (tidak error).
- [ ] Hanya read-only: tidak ada form, tidak ada endpoint write baru, tidak ada perubahan middleware/route.

## API / Endpoints (if any)

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| GET | `/admin/invitations/{invitation}` | auth + `role.admin` | Prop `invitation` diperluas dengan field isi (read-only) |

Tidak ada endpoint baru. Endpoint publik `GET /api/invitations/{slug}` tidak berubah.

## Data Model Changes (if any)

Tidak ada perubahan data model / migrasi. Hanya serialisasi di controller.

## Admin Panel Changes (if any)

- `app/Http/Controllers/Admin/InvitationController.php` (`show`): tambahkan field isi invitation ke payload Inertia `invitation`.
- `resources/js/types/index.ts`: perluas `AdminInvitationDetail` dengan field isi.
- `resources/js/pages/admin/invitations/show.tsx`: tampilkan section "Isi Undangan" (mempelai, acara, lokasi, story, gift, media) di atas section RSVP yang sudah ada.

## Definition of Done (acceptance criteria)

- [ ] Admin membuka `/admin/invitations/{id}` dan melihat isi invitation customer (mempelai, orang tua, tanggal/lokasi, story, gift, cover & galeri).
- [ ] Invitation dengan field kosong tetap membuka halaman tanpa error (menampilkan `—`).
- [ ] Customer tetap tidak bisa mengakses halaman admin (403) — tidak ada perubahan akses.
- [ ] Tests written and passing (`php artisan test`)

## Files / Areas Affected

- `app/Http/Controllers/Admin/InvitationController.php`
- `resources/js/types/index.ts`
- `resources/js/pages/admin/invitations/show.tsx`
- `tests/Feature/Admin/AdminPanelTest.php`

## Open Questions

- Tidak ada. Preview tampilan undangan persis seperti dilihat tamu tetap di luar scope (membutuhkan preview token milik customer).
