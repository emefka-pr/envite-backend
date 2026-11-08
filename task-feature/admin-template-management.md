# Feature: Admin Template Management

Memisahkan create template ke halaman sendiri sehingga index templates hanya berisi list.

## Goal

Admin perlu mengelola template invitation dengan alur yang jelas: halaman list untuk melihat & mengelola, halaman terpisah untuk membuat template baru, dan halaman terpisah untuk mengedit — konsisten dengan pola edit yang sudah ada.

## Context & Motivation

- Sebelumnya `/admin/templates` menggabungkan list + form create dalam satu halaman (`grid lg:grid-cols-3`), sedangkan edit sudah di halaman sendiri (`/admin/templates/{id}/edit`).
- Penggabungan membuat halaman sempit dan tidak konsisten.
- Form create dipindah ke `/admin/templates/create`, index menjadi list penuh dengan tombol **New Template**.

## Requirements

- [x] `/admin/templates` hanya berisi tabel list + tombol **New Template** di header.
- [x] Form create berada di halaman sendiri `/admin/templates/create`.
- [x] Submit create redirect ke list dengan flash success.
- [x] Edit & Delete tetap berjalan seperti sebelumnya (ActionMenu).
- [x] Halaman create punya tombol **Back to Templates**.
- [x] Form create & edit full width dengan grid 2 kolom (`sm:grid-cols-2`); field lebar (Thumbnail) dan tombol submit `sm:col-span-2`.

## API / Endpoints

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| GET | `/admin/templates` | `auth` + `role.admin` | list templates |
| GET | `/admin/templates/create` | `auth` + `role.admin` | form create (baru) |
| POST | `/admin/templates` | `auth` + `role.admin` | create (multipart thumbnail) |
| GET | `/admin/templates/{template}/edit` | `auth` + `role.admin` | form edit |
| PUT | `/admin/templates/{template}` | `auth` + `role.admin` | update |
| DELETE | `/admin/templates/{template}` | `auth` + `role.admin` | delete |

## Data Model Changes

Tidak ada.

## Admin Panel Changes

- `TemplateController::create()` baru → render `admin/templates/create`.
- Route `admin.templates.create` ditambahkan sebelum `templates/{template}/edit`.
- `pages/admin/templates.tsx` menjadi list-only; `pages/admin/templates/create.tsx` baru.

## Definition of Done (acceptance criteria)

- [x] Index hanya list + tombol New Template.
- [x] Halaman create terpisah dan berfungsi.
- [x] `php artisan test` hijau.
- [x] `npm run lint` & `npm run build` sukses.

## Files / Areas Affected

- `routes/admin.php`
- `app/Http/Controllers/Admin/TemplateController.php`
- `resources/js/pages/admin/templates.tsx`
- `resources/js/pages/admin/templates/create.tsx` (baru)
- `docs/PROJECT_CONTEXT.md`

## Open Questions

- Tidak ada.
