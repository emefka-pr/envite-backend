# Feature: Auth Hardening

Tiga perbaikan keamanan auth prioritas sedang dari audit (lanjut dari `email-verification.md`): (1) policy password reset tidak konsisten, (2) pesan error login membocorkan status akun, (3) ganti password tidak me-revoke `remember_token`/sesi lain.

## Goal

- Policy password **satu standar** di semua tempat (register, reset, ganti password di settings).
- Pesan error login **tidak membedakan** "kredensial salah" vs "akun non-aktif" (anti-enumeration).
- Setelah ganti password, `remember_me` lama dan sesi lain **langsung mati** (mencegah compromised session tetap hidup).

## Context & Motivation

Hasil audit keamanan auth:

1. **Password policy tidak konsisten** — Register memakai `Rules\Password::defaults()` ([RegisterRequest.php](../../../Projects/wed-inv/app/Http/Requests/Auth/RegisterRequest.php:20)), sedangkan reset password hanya `min:8` ([NewPasswordController.php](../../../Projects/wed-inv/app/Http/Controllers/Auth/NewPasswordController.php:31)). Password lemah seperti `12345678` lolos di reset tapi ditolak saat register.
2. **Login error membocorkan status akun** — Gagal kredensial → "The provided credentials do not match our records." tapi akun non-aktif → "Your account is inactive or suspended." ([AuthService.php](app/Services/AuthService.php:26)). Attacker bisa enumerasi mana akun yang ada tapi non-aktif.
3. **`remember_token` tidak di-revoke saat ganti password** — `NewPasswordController` me-reset `remember_token = Str::random(60)` (bagus), tapi `UserService::updatePassword` (settings) hanya update password. Akibatnya cookie `remember_me` dari sebelum ganti password tetap valid, dan sesi lain (device lain) tidak ter-invalidate.

## Requirements

### (1) Password Reset Consistency
- [ ] Ganti rule di `NewPasswordController::store`: `'password' => ['required', 'string', 'min:8', 'confirmed']` → `['required', 'confirmed', Rules\Password::defaults()]`.
- [ ] Import `Illuminate\Validation\Rules` di controller.
- [ ] Tidak ada perubahan UI — pesan error validasi otomatis dari Laravel.

### (2) Unify Login Error Message
- [ ] Di `AuthService::attempt`, ketika `$user->status !== 'active'`, **jangan throw** `ValidationException` dengan pesan khusus. Return `null` (sama seperti kredensial salah) sehingga controller menampilkan pesan generik "The provided credentials do not match our records."
- [ ] Controller [AuthenticatedSessionController.php](app/Http/Controllers/Auth/AuthenticatedSessionController.php:31) tidak perlu diubah — sudah menampilkan pesan generik saat `attempt()` return null.
- [ ] (UX tradeoff) User dengan akun non-aktif tidak lagi tahu alasan sebenarnya di UI; mereka tetap bisa menghubungi admin untuk aktivasi ulang. Ini disengaja untuk keamanan (anti-enumeration), diprioritaskan di atas UX.
- [ ] Update test yang sebelumnya mengharapkan pesan khusus non-aktif (`LoginTest::test_login_with_inactive_account_is_rejected_with_clear_message` → assert pesan generik yang sama dengan kredensial salah).

### (3) Revoke remember_token + Invalidate Sesi Lain
- [ ] Di `UserService::updatePassword`, tambah `'remember_token' => Str::random(60)` bersama password.
- [ ] Bonus (karena session driver = `database`): hapus sesi lain milik user tersebut kecuali sesi yang sedang aktif. Implementasi: di `SettingsController::updatePassword` atau `UserService`, setelah update sukses, jalankan:
  `DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', request()->session()->getId())->delete()`
  (parameter `Request` diteruskan, atau dipanggil dari controller via `UserService` dengan injeksi session id).
- [ ] Import `Illuminate\Support\Str` dan `Illuminate\Support\Facades\DB` bila dipakai.

## API / Endpoints

Tidak ada endpoint baru. Perilaku endpoint yang ada berubah:

| Method | Endpoint | Perubahan |
|--------|----------|-----------|
| POST | `/reset-password` | rule password sama seperti register (`Rules\Password::defaults()`) |
| POST | `/login` | pesan error akun non-aktif disamakan jadi generic |
| PUT | `/settings/password` | `remember_token` di-revoke + sesi lain di-invalidate |

## Data Model Changes

Tidak ada. Tabel `users` (`remember_token`) dan `sessions` (`user_id`, `id`) sudah ada.

## Admin Panel Changes

Tidak ada.

## Definition of Done (acceptance criteria)

- [ ] Reset password dengan password lemah (`12345678` atau yang melanggar `Password::defaults()`) → ditolak dengan error validasi.
- [ ] Login dengan akun `inactive`/`suspended` → pesan error **identik** dengan kredensial salah.
- [ ] Setelah ganti password di settings:
  - `remember_token` di database berubah,
  - sesi lain milik user tersebut terhapus dari tabel `sessions`, sesi saat ini tetap hidup.
- [ ] Feature test baru / yang di-update:
  - `PasswordResetTest` — tambah kasus password lemah ditolak.
  - `LoginTest` — update kasus akun non-aktif untuk assert pesan generik.
  - `SettingsTest` — assert `remember_token` berubah + sesi lain terhapus setelah ganti password.
  - `EmailVerificationTest` — tetap hijau (tidak ada regresi dari perubahan ini).
- [ ] `php artisan test` hijau (250+ test).
- [ ] `vendor\bin\pint --dirty` bersih.
- [ ] `npm run build` sukses.
- [ ] `docs/PROJECT_CONTEXT.md` § Auth diperbarui (policy password seragam + login error generic + revoke remember_token).

## Files / Areas Affected

- `app/Http/Controllers/Auth/NewPasswordController.php`
- `app/Services/AuthService.php`
- `app/Services/UserService.php` (dan/atau `app/Http/Controllers/SettingsController.php` untuk invalidate sesi)
- `tests/Feature/Auth/PasswordResetTest.php`
- `tests/Feature/Auth/LoginTest.php`
- `tests/Feature/SettingsTest.php`
- `docs/PROJECT_CONTEXT.md`

## Open Questions

1. **Pesan error akun non-aktif** — opsi yang dipilih adalah samakan jadi generic (lebih aman). Alternatif: tetap bedakan pesan tapi tambahkan delay logika? Diputuskan: **generic** untuk keamanan, karena enumerasi status akun adalah risiko nyata.
2. **Invalidate sesi lain** — disarankan sebagai bonus (session driver database). Jika dianggap terlalu agresif (user mungkin sedang login di device lain yang sah), opsi fallback: hanya revoke `remember_token` tanpa menghapus sesi. Diputuskan: **hapus sesi lain**, karena ini standar keamanan setelah ganti kredensial.
