# Feature: RSVP Monitoring (Customer & Admin)

Customer dan admin bisa melihat daftar RSVP masuk beserta ucapan, jumlah tamu, dan
ringkasan kehadiran — bukan hanya angka di dashboard.

## Goal

1. Customer punya halaman `/invitation/rsvps` berisi daftar RSVP milik undangannya.
2. Admin bisa membuka detail undangan (`/admin/invitations/{id}`) dan melihat RSVP-nya.
3. Ringkasan kehadiran (hadir / tidak hadir / ragu / total tamu) tampil konsisten di
   dashboard, halaman customer, dan halaman admin.

## Context & Motivation

- Dashboard customer hanya menampilkan agregat (`rsvp_count`, `attending_count`, dst).
  Pesan/ucapan dan jumlah tamu per RSVP tidak pernah ditampilkan.
- Admin hanya bisa toggle publish di `/admin/invitations`; tidak ada cara memverifikasi
  RSVP yang masuk (TASK.md Phase 6).
- Endpoint publik `GET /api/invitations/{slug}/wishes` sudah ada, tapi data yang sama
  tidak tersedia untuk pemilik undangan maupun admin.

## Requirements

- [x] Customer: `GET /invitation/rsvps` (auth + `role.customer`), hanya invitation miliknya.
- [x] Admin: `GET /admin/invitations/{invitation}` (auth + `role.admin`), semua invitation.
- [x] Filter `?attendance=hadir|tidak_hadir|ragu` (invalid dianggap "semua").
- [x] Pagination 15 per halaman + `withQueryString()` agar filter bertahan.
- [x] Ringkasan: total, hadir, tidak hadir, ragu, total tamu hadir
      (`SUM(COALESCE(guests, 1))` — konsisten dengan dashboard).
- [x] Bahasa UI Indonesia.

## API / Endpoints

Tidak ada endpoint API baru. Halaman web (Inertia):

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| GET | `/invitation/rsvps` | customer | daftar RSVP milik sendiri |
| GET | `/admin/invitations/{invitation}` | admin | detail undangan + RSVP + tamu |

## Data Model Changes

Tidak ada.

## Admin Panel Changes

- `admin/invitations` mendapat aksi **View details** di `ActionMenu`.
- Halaman baru `admin/invitations/show.tsx`.

## Definition of Done (acceptance criteria)

- [x] Customer bisa melihat RSVP + ucapan + jumlah tamu untuk undangannya sendiri.
- [x] Customer tidak bisa melihat RSVP undangan lain (query selalu dari user login).
- [x] Admin bisa melihat detail + RSVP undangan mana pun; customer 403.
- [x] Filter dan pagination bekerja.
- [x] `php artisan test` hijau.

## Files / Areas Affected

- `app/Repositories/RsvpRepository.php` (new)
- `app/Services/RsvpService.php` (new)
- `app/Http/Controllers/Customer/RsvpController.php` (new)
- `app/Http/Controllers/Admin/InvitationController.php`
- `app/Providers/AppServiceProvider.php`
- `routes/web.php`, `routes/admin.php`
- `resources/js/components/shared/pagination.tsx` (new)
- `resources/js/features/rsvp/{rsvp-summary,rsvp-table,attendance-badge}.tsx` (new)
- `resources/js/pages/invitation/rsvps.tsx` (new)
- `resources/js/pages/admin/invitations/show.tsx` (new)
- `resources/js/pages/admin/invitations.tsx`
- `resources/js/pages/dashboard/index.tsx`
- `resources/js/lib/navigation.ts`
- `resources/js/types/index.ts`
- `tests/Feature/Customer/RsvpTest.php` (new)
- `tests/Feature/Admin/AdminPanelTest.php`
- `docs/PROJECT_CONTEXT.md`

## Open Questions

- Export CSV, realtime, dan endpoint API khusus dashboard customer: ditunda.