# Feature: Admin User Management

Admin dapat melihat dan mengelola **seluruh akun** (admin + customer) dari satu halaman.

## Goal

Saat ini halaman `/admin/users` hanya menampilkan akun dengan `role = customer` dan hanya bisa mengubah status. Admin perlu mengelola seluruh akun terdaftar: melihat role, mengedit profil, mengubah role, dan mengatur status akun.

## Context & Motivation

- `UserRepository::paginateCustomers()` memfilter `where('role', 'customer')`, sehingga admin tidak terlihat.
- Belum ada cara promote customer menjadi admin (selain edit manual di database/seeder).
- Risiko lockout: admin bisa men-demote/suspend dirinya sendiri atau admin terakhir, sehingga panel tidak bisa diakses lagi. Perlu guard rail.

## Requirements

- [ ] Halaman `/admin/users` menampilkan **semua** akun, dengan kolom Role.
- [ ] Admin dapat mengedit profil akun: `name`, `email`, `phone`.
- [ ] Admin dapat mengganti password akun (opsional; kosong = tidak diubah).
- [ ] Admin dapat mengubah role: `customer` ↔ `admin`.
- [ ] Admin dapat mengubah status: `active` / `inactive` / `suspended`.
- [ ] Guard: admin tidak bisa mengubah role dirinya sendiri.
- [ ] Guard: admin tidak bisa men-demote admin terakhir.
- [ ] Guard: admin tidak bisa suspend/menonaktifkan dirinya sendiri.
- [ ] Guard: admin tidak bisa suspend/menonaktifkan admin terakhir.
- [ ] Label sidebar diganti `Customers` → `Users`, diposisikan tepat setelah Dashboard.
- [ ] Tidak termasuk: hapus akun.

## API / Endpoints

Ini halaman web Inertia, bukan REST API. Route terkait:

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| GET | `/admin/users` | `auth`, `role.admin` | daftar semua akun |
| PUT | `/admin/users/{user}` | `auth`, `role.admin` | update name/email/phone/role |
| PUT | `/admin/users/{user}/status` | `auth`, `role.admin` | update status |

## Data Model Changes

Tidak ada. Kolom `role`, `status`, `phone` sudah ada di tabel `users`.

## Admin Panel Changes

- Halaman `admin/users` (Inertia/React): tambah kolom Role, badge role, tombol Edit + modal edit.
- Route `admin.users.update` baru.

## Definition of Done (acceptance criteria)

- [ ] Semua akun tampil di `/admin/users` beserta role.
- [ ] Edit profil & role berfungsi dan tervalidasi (email unik).
- [ ] Guard rail diuji: self-role, last-admin demote, self-suspend, last-admin suspend.
- [ ] `php artisan test` hijau.
- [ ] `vendor\bin\pint --dirty` bersih.
- [ ] `npm run build` sukses.

## Files / Areas Affected

- `app/Repositories/UserRepository.php`
- `app/Services/UserService.php`
- `app/Http/Requests/Admin/UpdateUserRequest.php` (baru)
- `app/Http/Controllers/Admin/UserController.php`
- `routes/admin.php`
- `resources/js/lib/navigation.ts`
- `resources/js/types/index.ts`
- `resources/js/pages/admin/users.tsx`
- `tests/Feature/Admin/AdminPanelTest.php`
- `docs/PROJECT_CONTEXT.md`

## Open Questions

- Tidak ada.
