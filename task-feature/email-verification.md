# Feature: Email Verification

Tambah verifikasi email untuk semua akun baru (dan Saat ini unverified), agar tidak ada lagi kemungkinan register dengan email orang lain dan langsung auto-login ke dashboard.

## Goal

- User yang register **tidak langsung auto-login ke dashboard** seperti behaviour saat ini (`RegisteredUserController::store` → `auth()->login(...)` → redirect `dashboard`).
- User hanya bisa akses dashboard/admin setelah membuka link verifikasi dari emailnya, memastikan email tersebut benar-benar dimiliki user tersebut.
- Admin juga mendapat perlindungan yang sama.

## Context & Motivation

- Auth saat ini manual (tanpa starter-kit seperti Breeze/Jetstream/Fortify) dan **belum ada email verification sama sekali**:
  - Model `User` tidak implement `MustVerifyEmail`.
  - Tidak ada endpoint `verification.verify` / `verification.send` / `verification.notice`.
  - Registration langsung `auth()->login($user)` dan redirect ke dashboard.
- Risiko utama: siapa pun bisa register memakai email orang lain, mengklaim akun tersebut, dan menerima notifikasi/reset password untuk email yang bukan miliknya → **account takeover pasif**.
- `email_verified_at` sudah ada di skema `users` (migration `0001_01_01_000000`), dan tabel `password_reset_tokens` juga sudah tersedia.
- `config/mail.php` default masih `'log'` → di production perlu mailer nyata (SMTP / SES / Postmark / Resend).
- Fitur ini adalah prioritas 🔴 tertinggi dari audit keamanan auth (lihat `docs/PROJECT_CONTEXT.md` § Auth).

## Requirements

### Backend
- [ ] `User` implements `MustVerifyEmail` (`use Illuminate\Contracts\Auth\MustVerifyEmail`).
- [ ] Tambah endpoint standar Laravel (di dalam `routes/auth.php`):
    - `GET /email/verify/{id}/{hash}` → `verification.verify` (signed + throttle, `auth`).
    - `POST /email/verify` → `verification.send` (signed + throttle per user+IP).
    - `GET /email/verify/notice` → `verification.notice` (halaman Inertia untuk user belum verified).
- [ ] Tambah middleware `verified` (`Illuminate\Auth\Middleware\EnsureEmailIsVerified`) ke:
    - `routes/web.php` grup customer (`['auth', 'role.customer']` → `['auth', 'verified', 'role.customer']`).
    - `routes/admin.php` grup admin (`['auth', 'role.admin']` → `['auth', 'verified', 'role.admin']`).
- [ ] Ubah flow register:
    - `RegisteredUserController::store`: setelah `AuthService::register()` (yang sudah memicu `Registered` event), **jangan auto-login**; kirim/queue verifikasi email dan redirect ke `/login` dengan pesan flash `"Please check your email to verify your account."` ATAU auto-login lalu redirect ke `verification.notice` (disarankan: **auto-login → notice**, supaya UX tetap smooth tapi akses dashboard di-block oleh middleware).
    - `AuthService::register()` sudah `event(new Registered($user))`, jadi `MustVerifyEmail` akan otomatis mengirim notifikasi verifikasi.
- [ ] Anti-enumeration pada `verification.send`: response generik, throttle per user+IP (pola sama seperti `PasswordResetLinkController`).
- [ ] Update [UserRepository.php](../../../Projects/wed-inv/app/Repositories/UserRepository.php) `create()` bila perlu mengisi `email_verified_at = null` eksplisit (default sudah null).
- [ ] Atur `config/auth.php` password broker eksplisit: `'expire' => 60, 'throttle' => 60` (default Laravel, disarankan eksplisit).

### Frontend (Inertia + React)
- [ ] Halaman `auth/verify-email` (`resources/js/pages/auth/verify-email.tsx`): tampilkan status "email belum terverifikasi" + tombol "Resend verification email" yang mem-POST ke `verification.send`.
- [ ] Setelah register: redirect ke `/login` (atau `verification.notice`) dengan pesan UI yang sesuai.
- [ ] Tambahkan prop `auth.user` me-return `email_verified_at` sehingga layout authenticated bisa menampilkan banner "Please verify your email" bila masih kosong.
- [ ] (Opsional) Tampilkan toast/flash success setelah resend.

### Config / Infra / Mail
- [ ] `config/mail.php`: default `'log'` → diganti ke provider nyata di production, dan isi `.env`:
    - `MAIL_MAILER=smtp` (atau `ses` / `postmark` / `resend`)
    - `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`
    - `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME`
- [ ] `APP_URL` di seluruh environment harus URL publik agar link verifikasi valid.
- [ ] Pastikan DNS email terkonfigurasi: SPF, DKIM, DMARC untuk domain pengirim (jika belum).

## API / Endpoints

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| GET | `/email/verify/{id}/{hash}` | `auth`, signed, throttle | mem-verifikasi email dari link; redirect ke dashboard setelah sukses |
| POST | `/email/verify` | `auth`, throttle | kirim ulang email verifikasi (resend) |
| GET | `/email/verify/notice` | `auth` | halaman notice untuk user yang belum verified (Inertia) |

Middleware `verified` ditambahkan ke rute di bawah ini agar user unverified di-redirect ke `verification.notice`:
- `routes/web.php` grup customer (`dashboard`, `invitation/*`, dll.)
- `routes/admin.php` grup admin (seluruh `/admin/*`)

## Data Model Changes

- Tidak perlu migration baru. Kolom `email_verified_at` sudah ada (`0001_01_01_000000_create_users_table.php`).

## Admin Panel Changes

- Tidak ada perubahan halaman admin.
- User yang belum verified tidak bisa mengakses `/admin/*` karena middleware `verified`; ini intended.
- Admin tetap bisa melihat status verifikasi berisi di halaman `/admin/users` (opsional: tampilkan badge "Unverified").

## Definition of Done (acceptance criteria)

- [ ] User baru yang register tidak bisa mengakses `/dashboard` sebelum verifikasi email; diarahkan ke halaman notice.
- [ ] Buka link verifikasi dari email → `email_verified_at` terisi → akses dashboard/admin berfungsi normal.
- [ ] Resend endpoint bekerja, throttle per user+IP, dan tidak membocorkan apakah email sudah terdaftar (response generik).
- [ ] Feature test baru: `EmailVerificationTest` — register → belum verified → 302 ke notice; klik link signed → verified → 200 di dashboard.
- [ ] Tes ini mencakup admin: admin yang belum verified tidak bisa akses `/admin/*`.
- [ ] `php artisan test` hijau.
- [ ] `vendor\bin\pint --dirty` bersih.
- [ ] `npm run build` sukses.
- [ ] Konfigurasi mail production didokumentasikan di `.env.example` (tanpa secret) dan `docs/PROJECT_CONTEXT.md`.

## Files / Areas Affected

- `app/Models/User.php` (`implements MustVerifyEmail`)
- `app/Http/Controllers/Auth/RegisteredUserController.php` (hijau: jangan auto-login ke dashboard; baca catatan keputusan di Open Questions)
- `app/Http/Controllers/Auth/VerifyEmailController.php` — BARU (verify + resend + notice)
- `routes/auth.php` (tambah 3 endpoint verification)
- `routes/web.php` (middleware `verified` di grup customer)
- `routes/admin.php` (middleware `verified` di grup admin)
- `config/auth.php` (password broker eksplisit — opsional tapi disarankan)
- `config/mail.php` / `.env.example` (mailer production)
- `resources/js/pages/auth/verify-email.tsx` (baru)
- `resources/js/layouts/authenticated-layout.tsx` (banner unverified — opsional tapi disarankan)
- `tests/Feature/Auth/EmailVerificationTest.php` (baru)
- `docs/PROJECT_CONTEXT.md`

## Open Questions

1. **Flow register setelah verifikasi aktif** — dua opsi:
    - (a) **Jangan auto-login**: redirect ke `/login` dengan flash "check your email". Lebih aman, UX sedikit lebih panjang (register → buka email → klik link → login manual).
    - (b) **Auto-login → notice**: user langsung login setelah register tapi diblokir middleware `verified` dan diarahkan ke `verification.notice` sampai klik link. UX lebih smooth, masih aman karena akses dashboard dinatālo.
    Pendapat saat ini: **opsi (b)** — karena tidak mengubah ekspektasi UX yang sudah ada, tapi tetap menutup celah account-takeover.

2. **Throttle untuk `verification.send`** — disarankan `Limit::perMinute(5)` per user+IP yang sama seperti `password-email`. Apakah perlu lebih ketat?

3. **Admin existing yang belum verified** — apakah admin yang sudah ada harus di-verifikasi juga, atau diberikan grace period / pengecualian? Default yang aman: **admin juga harus verifikasi** sebelum bisa buka `/admin/*`.

4. **Notifikasi via email saja, atau tambah SMS/WA** — tidak termasuk scope ini; cukup email untuk saat ini.

5. **Integrasi dengan yang belum ada**: 2FA admin, login activity log, CAPTCHA/Turnstile tidak termasuk scope ini (prioritas 🟢 terpisah).

