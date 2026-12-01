# Feature: Backend Production Hardening (Non-Payment)

Backend hardening pass sebelum launch, tanpa mengintegrasikan payment gateway. Pembayaran tetap manual melalui konfirmasi admin, tetapi alur premium gating dibuat eksplisit, semua tindakan sensitif admin tercatat, respons HTTP diberi security headers, dan project punya runbook deployment + CI yang executable.

## Goal

Memastikan backend Laravel aman dioperasikan di production dengan pembayaran manual, tanpa mengubah alur bisnis inti (customer → invitation → guest → RSVP).

## Context & Motivation

Payment gateway sengaja ditunda. Model monetisasi sementara:

- Template gratis: customer publish langsung.
- Template berbayar: customer memilih template → sistem membuat satu `orders` status `pending` → admin konfirmasi pembayaran manual (transfer, dll.) → status `paid` → customer bisa publish.
- Admin punya override publish manual untuk kebutuhan operasional.

Yang kurang sebelumnya: strategi manual belum terdokumentasi, tindakan admin belum teraudit, security headers belum dikirim, dan belum ada CI/runbook deployment.

## Requirements

### 1. Strategi premium manual eksplisit

- [ ] Dokumentasikan alur manual: create order pending → admin confirm → unlock publish.
- [ ] Pastikan copy di dashboard/edit invitation menegaskan konfirmasi manual (bukan checkout otomatis).
- [ ] Dokumentasikan cara admin mengonfirmasi dan meng-override publish.
- [ ] Tambahkan test yang membuktikan alur manual: pending tidak bisa publish, paid bisa publish.

### 2. Audit log admin

- [ ] Tabel `admin_audit_logs`: `actor_id`, `action`, `target_type`, `target_id`, `old_values` (JSON, nullable), `new_values` (JSON, nullable), `ip_address`, `user_agent`, `created_at`, `updated_at`, `id`.
- [ ] Model `AuditLog` + `AuditLogService` dengan method `record(actor, action, target, old, new, request)`.
- [ ] Catat aksi sensitif: update/status user, publish/unpublish invitation (admin), ubah status order, create/update/delete template, create/update/delete tier, hide/show ucapan (admin).
- [ ] Jangan pernah simpan password, token, atau query string `?to=` / `?preview=` di audit log.
- [ ] Halaman admin `/admin/audit-logs` (read-only, pagination, filter action bila praktis) dengan test.
- [ ] Middleware/route hanya untuk `role.admin`.

### 3. Security headers

- [ ] Middleware `SecurityHeaders` global (web + api): `Content-Security-Policy`, `Referrer-Policy`, `X-Content-Type-Options`, `X-Frame-Options`, `Permissions-Policy`, dan HSTS hanya bila request HTTPS.
- [ ] CSP cukup longgar untuk Inertia/Vite dev tetapi ketat untuk production (`unsafe-inline` hanya untuk script/style yang dibutuhkan Vite/Inertia; tanpa `unsafe-eval` di production bila memungkinkan).
- [ ] Konfigurasi di `config/security.php` (toggle dan nilai env).
- [ ] Test assert header presence pada web dan api.

### 4. Production readiness

- [ ] Perbarui `.env.example`: mail production, `MAIL_EHLO_DOMAIN`, session secure flags, queue/cache storage, `FRONTEND_URL`, `CORS_ALLOWED_ORIGINS`.
- [ ] Tambah `docs/DEPLOYMENT.md`: target hosting, perintah release, queue worker (`php artisan queue:work`), scheduler cron (`schedule:run`), cache config/route, backup DB + media, restore, rollback ringan.
- [ ] Tambah contoh Supervisor config untuk queue worker dan contoh Nginx log format yang tidak mencatat query string (`$uri`, bukan `$request_uri`).
- [ ] Pastikan `GET /up` tetap menjadi health check dan didokumentasikan.
- [ ] Tambah skrip backup database (shell) yang aman dan konservatif.

### 5. CI pipeline

- [ ] `.github/workflows/ci.yml`: setup PHP 8.3 + Composer, `composer install`, `./vendor/bin/pint --test`, `php artisan test` (SQLite), setup Node, `npm ci`, `npm run lint`, `npm run typecheck`, `npm run build`.
- [ ] CI harus hijau sebelum merge ke `main`.

## API / Endpoints (if any)

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| GET | `/admin/audit-logs` | Admin | Inertia page, read-only list |
| GET | `/up` | none | Laravel health endpoint (sudah ada) |

Tidak ada perubahan API publik.

## Data Model Changes (if any)

- New table: `admin_audit_logs` (migration `2026_12_01_000000_create_admin_audit_logs_table`).
- New model: `App\Models\AuditLog`.
- Field JSON untuk `old_values` / `new_values`; `ip_address` string nullable; `user_agent` string nullable.
- Index pada `actor_id`, `target_type + target_id`, `created_at`, dan `action`.

## Admin Panel Changes (if any)

- Tambah nav menu "Audit Logs" di sidebar admin.
- Tambah halaman `resources/js/pages/admin/audit-logs.tsx` (tabel read-only + pagination).
- Tambah route `admin.audit-logs.index` di `routes/admin.php`.

## Definition of Done (acceptance criteria)

- [ ] Premium publish untuk template berbayar ditolak sebelum order `paid`, diizinkan sesudahnya (test).
- [ ] Aksi sensitif admin menghasilkan baris `admin_audit_logs` (test).
- [ ] Customer tidak bisa akses `/admin/audit-logs` (403).
- [ ] Admin bisa membuka `/admin/audit-logs` dan melihat catatan terbaru desc (test).
- [ ] Semua respons web/api memuat header security yang dikonfigurasi (test).
- [ ] `php artisan test` hijau, `./vendor/bin/pint --test` hijau.
- [ ] `npm run lint`, `npm run typecheck`, dan `npm run build` hijau.
- [ ] CI workflow ada dan sintaks YAML valid.
- [ ] `docs/DEPLOYMENT.md` ada dan memuat perintah release, queue, scheduler, backup/restore, serta contoh Nginx/Supervisor.

## Files / Areas Affected

- `database/migrations/2026_12_01_000000_create_admin_audit_logs_table.php`
- `app/Models/AuditLog.php`
- `app/Services/AuditLogService.php`
- `app/Http/Middleware/SecurityHeaders.php`
- `config/security.php`, `bootstrap/app.php`
- Admin controllers/services yang relevan (user, order, invitation, template, tier, wish)
- `routes/admin.php`, `resources/js/pages/admin/audit-logs.tsx`, `resources/js/lib/navigation.ts`
- `.env.example`, `docs/DEPLOYMENT.md`, `scripts/backup-database.sh`
- `.github/workflows/ci.yml`
- `tests/Feature/Admin/AuditLogTest.php`, `tests/Feature/SecurityHeadersTest.php`, perluasan `tests/Feature/PremiumGatingTest.php`

## Open Questions

- Apakah admin perlu 2FA? Ditunda ke fase berikutnya (butuh package `pragmarx/google2fa-laravel` + flow recovery).
- Apakah notifikasi email RSVP/expired perlu masuk scope ini? Ditunda; prioritas ini fokus pada audit, headers, deployment, dan CI.
- Apakah E2E lintas Astro perlu dibuat sekarang? Direkomendasikan sebagai PR terpisah karena butuh build Astro + Playwright.
