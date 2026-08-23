# Wedding Invitation Platform — Backend

Backend (REST API + Admin Panel) untuk platform undangan nikah SaaS mini.

**Stack:** Laravel 13, Filament v5 (admin panel), Laravel Sanctum (API token auth), MySQL.

## Fitur

- **Publik (tanpa login):** halaman undangan via slug, submit RSVP.
- **Customer (API token):** register/login, kelola 1 undangan, upload foto, lihat RSVP.
- **Admin (Filament panel):** kelola customer, template, approve invitation, lihat order.

## Prasyarat

- PHP >= 8.2 (disarankan 8.3+)
- Composer 2.x
- MySQL 8.x
- Ekstensi PHP: `pdo_mysql`, `mbstring`, `gd`/`imagick` (untuk upload gambar)

## Instalasi

```bash
# 1. Clone / salin project
# 2. Install dependensi
composer install

# 3. Buat file .env dari contoh
cp .env.example .env

# 4. Generate app key
php artisan key:generate

# 5. Edit .env — sesuaikan kredensial database (DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD)

# 6. Buat database (contoh via MySQL)
mysql -u root -e "CREATE DATABASE wedding_invitation_v1 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 7. Migrate + seed
php artisan migrate --seed

# 8. Storage link (untuk akses file upload)
php artisan storage:link

# 9. Jalankan server
php artisan serve
```

Akses default: `http://localhost:8000`

## Kredensial Default (DEV)

Seeder membuat:

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@example.com` | `password` |
| Customer | `customer@example.com` | `password` |

> **Jangan gunakan kredensial ini di production.**

## API Endpoints

### Auth

| Method | Endpoint | Auth | Keterangan |
|--------|----------|------|------------|
| POST | `/api/auth/register` | — | Daftar customer, return user + token |
| POST | `/api/auth/login` | — | Login, return user + token |
| POST | `/api/auth/logout` | Bearer | Hapus token saat ini |
| GET | `/api/auth/me` | Bearer | Data user yang login |

### Publik (Undangan)

| Method | Endpoint | Auth | Keterangan |
|--------|----------|------|------------|
| GET | `/api/invitations/{slug}` | — | Detail undangan (hanya `is_published`) |
| GET | `/api/invitations/{slug}/guest/{code}` | — | Data tamu berdasarkan slug_code |
| POST | `/api/invitations/{slug}/rsvp` | — | Submit RSVP (rate limit 5/menit/IP) |

```
attendance: hadir | tidak_hadir | ragu
```

### Customer Dashboard

> Semua endpoint di bawah butuh `Authorization: Bearer {token}`.

| Method | Endpoint | Keterangan |
|--------|----------|------------|
| GET | `/api/customer/invitation` | Invitation milik user login |
| POST | `/api/customer/invitation` | Buat invitation (`template_id`, `groom_name`, `bride_name`) |
| PUT | `/api/customer/invitation` | Update invitation milik user login |
| POST | `/api/customer/invitation/cover` | Upload cover (`cover` image, max 5MB) |
| POST | `/api/customer/invitation/gallery` | Upload gallery (`gallery[]`, max 5MB per file) |

## Admin Panel

Buka `http://localhost:8000/admin` — hanya akun dengan **role admin** yang bisa login. Resource: Template, Invitation, User (customer), Order.

## Menjalankan Test

```bash
php artisan test
```

## Catatan

- CORS di `config/cors.php` mengizinkan `http://localhost:4321` (Astro dev) + placeholder production. Update `allowed_origins` dengan domain final frontend Anda.
- File upload disimpan di `storage/app/public/...` dan diakses via `http://localhost:8000/storage/...`.
