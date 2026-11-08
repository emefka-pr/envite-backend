# Feature: User Settings

Halaman settings agar user (admin & customer) dapat mengedit profil dan mengganti password sendiri.

## Goal

User yang sudah login perlu bisa memperbarui data akunnya (nama, email, phone) dan mengganti password, tanpa harus lewat admin.

## Context & Motivation

- Saat ini tidak ada halaman profile/settings sama sekali.
- Topbar hanya punya Dark Mode dan Sign out.
- Admin punya manajemen user, tapi user sendiri tidak bisa mengubah datanya.

## Requirements

- [ ] Menu **Settings** di topbar, tepat di bawah Dark Mode (untuk kedua role).
- [ ] Halaman `/settings` dapat diakses semua user terautentikasi.
- [ ] Edit profil: `name`, `email`, `phone`.
- [ ] Ganti password: wajib isi current password, lalu new password + konfirmasi.
- [ ] Email harus unik (abaikan email milik sendiri).
- [ ] Tampilkan flash success setelah simpan.

## API / Endpoints

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| GET | `/settings` | `auth` | halaman settings |
| PUT | `/settings/profile` | `auth` | update name/email/phone |
| PUT | `/settings/password` | `auth` | current_password + password confirmed |

## Data Model Changes

Tidak ada.

## Admin Panel Changes

Tidak ada. Ini halaman user-facing, bukan admin panel.

## Definition of Done (acceptance criteria)

- [ ] Settings muncul di topbar di bawah Dark Mode.
- [ ] Profil & password bisa diubah, tervalidasi.
- [ ] Current password salah ditolak; konfirmasi tidak cocok ditolak.
- [ ] `php artisan test` hijau.
- [ ] `vendor\bin\pint --dirty` bersih.
- [ ] `npm run build` sukses.

## Files / Areas Affected

- `routes/auth.php`
- `app/Http/Controllers/SettingsController.php` (baru)
- `app/Http/Requests/Settings/UpdateProfileRequest.php` (baru)
- `app/Http/Requests/Settings/UpdatePasswordRequest.php` (baru)
- `app/Services/UserService.php`
- `resources/js/pages/settings/index.tsx` (baru)
- `resources/js/components/shared/topbar.tsx`
- `tests/Feature/SettingsTest.php` (baru)
- `docs/PROJECT_CONTEXT.md`

## Open Questions

- Tidak ada.
