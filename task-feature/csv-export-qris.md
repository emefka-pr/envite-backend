# Feature: CSV Export (Guests & RSVPs) + QRIS Image

Export data customer ke CSV dan upload gambar QRIS untuk section hadiah.

## Goal

Memudahkan customer (dan admin internal) mengelola data tamu/RSVP, serta menampilkan kode QRIS di section hadiah undangan publik.

## Context & Motivation

- Halaman tamu dan RSVP sudah kaya (filter, pagination, status opened), tetapi belum ada cara mengunduh data untuk keperluan administratif (surat undangan fisik, koordinasi panitia, dll.).
- Section hadiah sudah mendukung rekening/e-wallet dan alamat fisik, tetapi QRIS belum ada. QRIS sangat umum untuk hadiah digital di Indonesia.
- Keduanya melekat pada alur yang sudah ada (`uploadCover` pattern, `listForUser`, `listForInvitation`) sehingga berisiko rendah.

## Requirements

### 1. CSV Export

- [ ] `GET /invitation/guests/export` → CSV tamu milik customer yang login (semua tamu invitation-nya).
- [ ] `GET /invitation/rsvps/export` → CSV RSVP milik customer yang login (semua, tanpa filter).
- [ ] Header + kolom: tamu (`name, phone, max_pax, is_attending, has_opened, first_opened_at, open_count, share_link`); RSVP (`name, guest_name, attendance, guests, message, is_hidden, created_at`).
- [ ] Response `text/csv` dengan UTF-8 BOM agar Excel Indonesia membuka dengan benar, dan header `Content-Disposition: attachment; filename="guests-{slug}.csv"`.
- [ ] Customer tanpa invitation mendapat 404. Customer lain tidak bisa mengunduh CSV milik orang lain (ownership enforced di service).
- [ ] Tombol "Export CSV" di header halaman tamu dan RSVP.

### 2. QRIS image

- [ ] Kolom `gift_qris_image` (nullable string) di `invitations`.
- [ ] `POST /invitation/gift-qris` dan `DELETE /invitation/gift-qris` untuk customer.
- [ ] Validasi `image|max:5120`, normalisasi via `ImageUploadService` (WebP, max 1200px).
- [ ] Ganti QRIS menghapus file lama; hapus QRIS menghapus file + kolom.
- [ ] `InvitationResource` mengekspos `gift_qris_image` sebagai URL absolut (atau null).
- [ ] Form edit invitation menampilkan uploader QRIS di section hadiah (preview + hapus + upload).
- [ ] Frontend Astro bisa render QRIS dari field baru (backend hanya menyediakan data).

## API / Endpoints (if any)

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| GET | `/invitation/guests/export` | Customer | CSV download |
| GET | `/invitation/rsvps/export` | Customer | CSV download |
| POST | `/invitation/gift-qris` | Customer | upload QRIS image |
| DELETE | `/invitation/gift-qris` | Customer | remove QRIS image |

## Data Model Changes (if any)

- Migration `2026_12_02_000000_add_gift_qris_image_to_invitations_table.php`: `gift_qris_image` nullable string.
- Fillable model `Invitation` ditambah `gift_qris_image`.

## Admin Panel Changes (if any)

- Tidak ada.

## Definition of Done (acceptance criteria)

- [ ] Customer mengunduh CSV tamu/RSVP berisi baris miliknya saja (test header, content-type, jumlah baris).
- [ ] Customer lain menerima 404 untuk export milik orang lain.
- [ ] Upload QRIS menyimpan path dan menghapus file lama saat diganti (test).
- [ ] Hapus QRIS mengosongkan kolom dan menghapus file.
- [ ] API publik mengekspos `gift_qris_image` sebagai URL absolut / null.
- [ ] `php artisan test` hijau, Pint, ESLint, typecheck, build hijau.

## Files / Areas Affected

- `database/migrations/2026_12_02_000000_add_gift_qris_image_to_invitations_table.php`
- `app/Models/Invitation.php`
- `app/Http/Controllers/Customer/GuestController.php` (export)
- `app/Http/Controllers/Customer/RsvpController.php` (export)
- `app/Services/GuestService.php`, `app/Services/RsvpService.php` (export data)
- `app/Http/Controllers/Customer/InvitationController.php`, `app/Services/InvitationService.php` (QRIS upload/delete)
- `app/Http/Requests/Customer/UploadGiftQrisRequest.php`
- `app/Http/Resources/InvitationResource.php`
- `routes/web.php`
- `resources/js/pages/invitation/guests.tsx`, `rsvps.tsx`, `edit.tsx`
- `tests/Feature/Customer/CsvExportTest.php`, `tests/Feature/Customer/GiftQrisTest.php`

## Open Questions

- Apakah admin perlu tombol export juga? Ditunda — cukup customer untuk MVP.
- Apakah QRIS perlu validasi content (decode QR)? Tidak untuk MVP, cukup image validation.
