# Feature: Transactional Notifications & Customer Expiry Lifecycle

Notifikasi email queued untuk peristiwa penting dan customer lifecycle yang lebih lengkap, tanpa mengintegrasikan payment gateway.

## Goal

Memastikan customer dan admin menerima email yang berguna pada momen penting, dan customer punya kontrol atas expiry invitation (termasuk auto-expiry).

## Context & Motivation

Backend sudah punya fondasi transactional email untuk verifikasi dan reset password. Yang kurang:

- Email RSVP baru ke customer (sekarang customer harus cek dashboard manual).
- Email invitation mau expired / sudah published / order pending ke admin.
- Customer tidak bisa mengedit `expired_at`.
- Publish tidak mengisi `expired_at` otomatis, sehingga invitation bisa live tanpa batas waktu bila customer tidak mengatur.

## Requirements

### 1. Notifikasi email queued

- [ ] Gunakan `App\Notifications\...` dengan `ShouldQueue` dan `MailMessage`.
- [ ] RSVP baru (create, bukan update) → email ke owner invitation: nama tamu, status kehadiran, pesan singkat.
- [ ] Invitation di-publish oleh customer → email konfirmasi ke owner dengan link share.
- [ ] Invitation mau expired (H-7) → email pengingat ke owner. Command harian `invitations:remind-expiring` + scheduler.
- [ ] Order `pending` baru → email ke admin (semua admin aktif) dengan ringkasan order.
- [ ] Semua notifikasi tahan terhadap kegagalan satu recipient: kegagalan pengiriman tidak menggagalkan request utama (queue + `tries=3`).
- [ ] Preview teks diuji dengan `Notification::fake()` dan `Mail::fake()`.

### 2. Customer expiry lifecycle

- [ ] Customer dapat mengedit `expired_at` via `PUT /invitation` (`expired_at` nullable date, tidak boleh di masa lalu bila diisi).
- [ ] Saat publish (customer maupun admin override), bila `expired_at` kosong dan `resepsi_date` terisi → isi otomatis `resepsi_date + 30 hari`.
- [ ] Form edit invitation menampilkan field expiry (date input) + hint auto-expiry.
- [ ] Admin dashboard menampilkan invitation yang akan expired dalam 7 hari (badge/list).

### 3. Command & scheduler

- [ ] `invitations:remind-expiring` command: kirim email ke owner invitation published yang `expired_at` antara hari ini dan 7 hari ke depan, sekali per invitation per hari (idempoten via cache key harian).
- [ ] Jadwalkan via `routes/console.php` setiap hari 08:00.

## API / Endpoints (if any)

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| PUT | `/invitation` | Customer | menerima `expired_at` opsional (date nullable) |
| GET | `/admin` | Admin | metrics memuat `expiring_invitations` |

Tidak ada API publik baru.

## Data Model Changes (if any)

- Tidak ada migration baru. `expired_at` sudah ada di invitations.
- Notifikasi memakai `Mail::queue()` / `Notification::send()` dengan queue `database`.

## Admin Panel Changes (if any)

- Tambah `expiring_invitations` ke metrics dashboard admin (maks 10 terbaru, beserta pemilik dan tanggal).
- Tambah field expiry date di form edit invitation customer.

## Definition of Done (acceptance criteria)

- [ ] RSVP baru mengirim email queued ke owner (test dengan `Notification::fake()` tidak gagalkan request).
- [ ] Publish customer mengirim email konfirmasi dengan link share.
- [ ] Command `invitations:remind-expiring` mengirim pengingat H-7 dan idempoten per hari.
- [ ] Order pending baru mengirim email ke admin aktif.
- [ ] Customer bisa update `expired_at`; validasi menolak tanggal lampau.
- [ ] Publish tanpa `expired_at` mengisi `resepsi_date + 30 hari` (test).
- [ ] Admin dashboard memuat `expiring_invitations`.
- [ ] `php artisan test` hijau, Pint, ESLint, typecheck, dan build hijau.

## Files / Areas Affected

- `app/Notifications/*.php` (baru)
- `app/Services/InvitationService.php` (auto-expiry saat publish)
- `app/Http/Requests/Customer/UpdateInvitationRequest.php` (validasi `expired_at`)
- `app/Repositories/DashboardRepository.php` (expiring list)
- `app/Console/Commands/RemindExpiringInvitations.php` + `routes/console.php`
- `app/Http/Controllers/Api/InvitationPublicController.php` (notifikasi RSVP)
- `app/Repositories/OrderRepository.php` (notifikasi order pending)
- `resources/js/pages/invitation/edit.tsx` (field expiry)
- `resources/js/pages/admin/dashboard.tsx` (badge expiring)
- `tests/Feature/NotificationTest.php`, `tests/Feature/Customer/CustomerDashboardTest.php` (perluasan)

## Open Questions

- Apakah notifikasi perlu template email HTML yang lebih kaya? Ditunda — MVP memakai teks + tombol dasar.
- Apakah reminder perlu H-1 juga? Ditunda, mulai dari H-7.
- Apakah notifikasi RSVP perlu throttling per invitation (misal maksimal 1 email/5 menit)? Ditunda; queue dan `tries=3` cukup untuk MVP.
