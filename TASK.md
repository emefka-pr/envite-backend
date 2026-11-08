# Instruksi Pengerjaan Backend Laravel — Wedding Invitation Platform

> **DOKUMEN HISTORIS.** Ini instruksi awal (Phase 0–6) dan **tidak lagi
> menggambarkan kondisi kode**. Bagian "Admin Panel (Filament)" sudah tidak
> berlaku — admin panel kini Inertia + React, dan Sanctum sudah dihapus.
> Acuan terkini: `docs/OVERVIEW.md` dan `docs/PROJECT_CONTEXT.md`.

Dokumen ini berisi instruksi bertahap untuk agentic coding tool. Kerjakan **PHASE 0** dulu sampai selesai dan bisa dijalankan (`php artisan serve` jalan tanpa error) sebelum lanjut ke phase berikutnya. Setiap phase punya "Definition of Done" — jangan lanjut ke phase berikutnya kalau itu belum terpenuhi.

---

## Context Singkat (baca dulu sebelum mulai)

Ini adalah backend untuk platform undangan nikah bertipe SaaS mini dengan 3 role:
- **Admin**: kelola customer, kelola template undangan, approve/monitor invitation, lihat order.
- **Customer**: login, punya 1 invitation, edit data pengantin, upload foto, lihat RSVP masuk.
- **Publik (tanpa login)**: buka halaman undangan via slug, isi RSVP. Frontend publik dibuat terpisah (Astro/React), backend ini HANYA menyediakan REST API untuk bagian publik + dashboard customer. Admin panel pakai Filament (server-rendered, bukan API).

Stack: Laravel (versi terbaru stabil), Filament v3 untuk admin panel, Sanctum untuck API token auth, MySQL.

---

## PHASE 0 — Instalasi & Setup Project

### Tugas
1. Cek versi PHP dan Composer terinstall, minimal PHP 8.2.
2. Buat project baru: `composer create-project laravel/laravel ` pada folder ini.
3. Masuk ke folder project, setup `.env`:
   - Set `APP_NAME`, `APP_URL=http://localhost:8000`.
   - Set koneksi database (tanyakan ke user MySQL, default asumsikan MySQL jika tidak dijawab, database name `wedding_invitation_v1`).
4. Buat database sesuai `.env` (jalankan via CLI database atau migration langsung kalau db sudah ada).
5. Install package:
   ```
   composer require laravel/sanctum
   composer require filament/filament:"^3.0"
   ```
6. Jalankan `php artisan filament:install --panels`.
7. Jalankan `php artisan storage:link`.
8. Pastikan `php artisan serve` bisa jalan tanpa error dan menampilkan halaman default Laravel di browser/curl.
9. Init git repo, buat `.gitignore` standar Laravel (pastikan `.env`, `vendor/`, `node_modules/` ter-exclude), commit awal dengan pesan `chore: initial laravel project setup`.

### Definition of Done
- [ ] `php artisan serve` jalan tanpa error.
- [ ] `php artisan migrate` (dengan tabel default Laravel) berhasil connect ke database.
- [ ] Filament ter-install, halaman `/admin` bisa diakses (meski belum ada resource).
- [ ] Git repo sudah ada, commit pertama sudah masuk.

---

## PHASE 1 — Database Schema (Migration & Model)

### Tugas
Buat migration untuk tabel-tabel berikut, urut sesuai dependency (users dulu karena jadi FK di tabel lain):

1. **Modifikasi tabel `users`** (tambah kolom via migration baru, jangan edit migration default):
   - `role` enum('admin','customer') default 'customer'
   - `phone` string nullable
   - `status` enum('active','inactive','suspended') default 'active'

2. **`templates`**: name, slug (unique), thumbnail (nullable), preview_url (nullable), component_slug, category (nullable), is_premium (boolean default false), price (decimal nullable), status enum('active','inactive') default 'active'.

3. **`invitations`**: user_id (FK users, cascade delete), template_id (FK templates), slug (unique), groom_name, bride_name, groom_nickname (nullable), bride_nickname (nullable), akad_date (datetime nullable), akad_location (text nullable), resepsi_date (datetime nullable), resepsi_location (text nullable), location_map_url (nullable), cover_image (nullable), gallery (json nullable), story (text nullable), music_url (nullable), is_published (boolean default false), expired_at (date nullable), view_count (unsigned int default 0).

4. **`guests`**: invitation_id (FK invitations, cascade delete), name, slug_code (unique), is_attending (boolean nullable).

5. **`rsvps`**: invitation_id (FK invitations, cascade delete), guest_id (FK guests nullable), name, attendance enum('hadir','tidak_hadir','ragu'), message (text nullable).

6. **`orders`**: user_id (FK users), invitation_id (FK invitations nullable), template_id (FK templates), amount (decimal), status enum('pending','paid','failed','expired') default 'pending', payment_method (nullable), paid_at (datetime nullable).

Setelah migration, buat Model untuk masing-masing (`User` sudah ada, tinggal modif) dengan:
- `$fillable` sesuai kolom masing-masing (kecuali id, timestamps).
- `$casts` yang perlu: `gallery` → array, `akad_date`/`resepsi_date`/`paid_at` → datetime, `is_published`/`is_premium`/`is_attending` → boolean.
- Relasi Eloquent sesuai skema (lihat referensi relasi di bawah).
- Method `isAdmin()` di model User.

**Referensi relasi:**
```
User hasMany Invitation, hasMany Order
Template hasMany Invitation
Invitation belongsTo User, belongsTo Template, hasMany Guest, hasMany Rsvp
Guest belongsTo Invitation, hasOne Rsvp
Rsvp belongsTo Invitation, belongsTo Guest
Order belongsTo User, belongsTo Invitation, belongsTo Template
```

Terakhir jalankan `php artisan migrate` dan buat 1 seeder sederhana (`DatabaseSeeder`) yang generate: 1 admin user, 1 customer user, 1 template, 1 invitation contoh — supaya ada data untuk testing manual di phase-phase berikutnya.

### Definition of Done
- [ ] Semua migration jalan tanpa error (`php artisan migrate:fresh --seed`).
- [ ] Semua model punya relasi yang bisa dites via `php artisan tinker` (misal `User::first()->invitations`).
- [ ] Seeder berhasil isi data dummy.
- [ ] Commit: `feat: database schema and models`.

---

## PHASE 2 — Autentikasi (Register/Login Customer via API)

### Tugas
1. Install & konfigurasi Sanctum untuk token-based auth (bukan cookie/SPA mode — frontend Astro beda origin).
2. Buat `AuthController` di `app/Http/Controllers/Api/` dengan method:
   - `register` — validasi name, email (unique), password (min 8, confirmed), phone (nullable). Set role otomatis `customer`, status `active`. Return user + token.
   - `login` — validasi email + password. Cek `status === 'active'`, kalau tidak return error jelas. Return user + token.
   - `logout` — hapus current token, butuh middleware `auth:sanctum`.
   - `me` — return data user yang sedang login.
3. Daftarkan route di `routes/api.php` di bawah prefix `auth`.
4. Setup CORS di `config/cors.php`: izinkan origin dari Astro dev (`http://localhost:4321`) dan production (tanyakan domain ke user, jika belum ada pakai placeholder `https://namadomain.com` dan beri komentar TODO).
5. Setup `.env` tambahan: `SANCTUM_STATEFUL_DOMAINS`, `SESSION_DOMAIN` (opsional karena pakai token, bukan cookie — tapi siapkan untuk jaga-jaga).

### Definition of Done
- [ ] `POST /api/auth/register` berhasil, return token, user baru muncul di DB dengan role customer.
- [ ] `POST /api/auth/login` berhasil dengan kredensial dari seeder, return token.
- [ ] `GET /api/auth/me` dengan header `Authorization: Bearer {token}` return data user yang benar.
- [ ] Login dengan password salah return error 422 dengan pesan jelas, bukan 500.
- [ ] Login dengan status inactive ditolak dengan pesan jelas.
- [ ] Test manual pakai curl/Postman didokumentasikan hasilnya (screenshot atau output curl) di PR description / commit message.
- [ ] Commit: `feat: customer authentication api`.

---

## PHASE 3 — API Publik untuk Frontend Undangan (Astro)

**Ini API paling kritis** karena dikonsumsi frontend publik tanpa login. Prioritaskan kebenaran data dan keamanan (jangan expose data invitation yang belum `is_published`).

### Tugas
1. Buat `InvitationResource` (`app/Http/Resources/`) yang meng-cover field aman untuk publik: slug, groom_name, bride_name, nickname, tanggal & lokasi akad/resepsi, location_map_url, cover_image, gallery, story, music_url, dan nested `template` (hanya slug + component_slug). **Jangan** expose user_id, id internal, atau data customer lain.
2. Buat `InvitationPublicController` (`app/Http/Controllers/Api/`) dengan method:
   - `show($slug)` — query invitation `where slug = $slug AND is_published = true`, kalau tidak ketemu return 404. Increment `view_count`. Return via `InvitationResource`.
   - `storeRsvp(Request $request, $slug)` — validasi name (required), attendance (required, in: hadir/tidak_hadir/ragu), message (nullable, max 1000), guest_id (nullable, exists:guests,id). Simpan ke tabel rsvps.
   - `showGuest($slug, $code)` — cari guest berdasarkan `slug_code` di dalam invitation tersebut, untuk fitur "Kepada Yth. [Nama Tamu]".
3. Daftarkan route di `routes/api.php` prefix `invitations`, semua **tanpa** middleware auth.
4. Tambahkan rate limiting khusus untuk endpoint RSVP (5 request/menit per IP) supaya tidak bisa di-spam.
5. Test seluruh endpoint dengan data dari seeder Phase 1.

### Definition of Done
- [ ] `GET /api/invitations/{slug}` return JSON lengkap sesuai resource, HANYA untuk invitation yang `is_published = true`.
- [ ] `GET /api/invitations/{slug}` untuk invitation yang belum published return 404.
- [ ] `POST /api/invitations/{slug}/rsvp` berhasil simpan data, return 201.
- [ ] RSVP dengan `attendance` invalid (bukan salah satu dari 3 pilihan) return 422.
- [ ] Rate limit RSVP teruji (request ke-6 dalam 1 menit dari IP sama return 429).
- [ ] `view_count` bertambah setiap kali endpoint `show` diakses.
- [ ] Commit: `feat: public api for invitation frontend`.

---

## PHASE 4 — Dashboard API untuk Customer

### Tugas
Buat `CustomerInvitationController` (`app/Http/Controllers/Api/`), semua route di bawah middleware `auth:sanctum` dan prefix `customer`:

1. `show` — return invitation milik user yang login (`$request->user()->invitations()->first()`). Kalau belum ada, return 404 dengan pesan jelas.
2. `store` — buat invitation baru untuk user yang login. Validasi `template_id` (harus ada & `status = active` di tabel templates), `groom_name`, `bride_name`. Generate `slug` otomatis dari nama + random string supaya unique (pakai `Str::slug()` + `Str::random(4)`).
3. `update` — update invitation milik user yang login saja (jangan sampai customer A bisa update invitation customer B — validasi kepemilikan di query, bukan cuma di frontend).
4. `uploadCover` — validasi file image, max 5MB, simpan ke `storage/app/public/invitations/covers`, update kolom `cover_image`.
5. `uploadGallery` — terima multiple file, validasi masing-masing image max 5MB, simpan ke `storage/app/public/invitations/gallery`, append ke kolom `gallery` (jangan overwrite array lama).

Buat juga `InvitationPolicy` (`php artisan make:policy InvitationPolicy --model=Invitation`) dengan method `view` dan `update` yang cek `$user->id === $invitation->user_id || $user->isAdmin()`, sebagai extra layer keamanan untuk endpoint yang nanti menerima ID langsung.

### Definition of Done
- [ ] Customer yang login bisa create, view, update invitation miliknya sendiri.
- [ ] Customer A tidak bisa mengakses/mengubah invitation milik Customer B (test eksplisit ini, bukan diasumsikan aman).
- [ ] Upload cover image berhasil, file tersimpan dan bisa diakses via URL `storage/...`.
- [ ] Upload gallery berhasil append, tidak menghapus foto lama.
- [ ] Semua endpoint reject request tanpa token (401).
- [ ] Commit: `feat: customer dashboard api`.

---

## PHASE 5 — Admin Panel (Filament)

### Tugas
1. Buat resource Filament untuk: `Template`, `Invitation`, `User` (khusus tampilkan role customer), `Order`.
   ```
   php artisan make:filament-resource Template --generate
   php artisan make:filament-resource Invitation --generate
   php artisan make:filament-resource User --generate
   php artisan make:filament-resource Order --generate
   ```
2. **TemplateResource**: form dengan field name (auto-generate slug via `live()` + `afterStateUpdated`), slug, component_slug (dengan helper text menjelaskan ini harus match nama folder di project Astro), thumbnail (FileUpload image), category, is_premium (toggle), price (muncul kondisional kalau is_premium true), status (select).
3. **InvitationResource**: form dengan select user (searchable, relationship), select template (searchable), field-field data pengantin, toggle is_published, date expired_at. Table view menampilkan groom_name, bride_name, nama customer, nama template, status published (icon boolean), view_count, expired_at, dengan filter `is_published`.
4. **UserResource**: override `getEloquentQuery()` supaya cuma tampilkan `role = customer` (admin tidak perlu manage sesama admin dari sini). Tampilkan status (bisa diubah admin untuk suspend customer bermasalah).
5. **OrderResource**: read-mostly, tampilkan data order dengan filter status.
6. Batasi akses panel Filament hanya untuk role admin — implementasikan `canAccessPanel()` di model User: `return $this->role === 'admin';`
7. Buat admin user pertama via `php artisan make:filament-user` (atau pastikan seeder Phase 1 sudah membuatnya dengan role admin).

### Definition of Done
- [ ] Login ke `/admin` hanya bisa dengan akun role admin; akun customer ditolak akses.
- [ ] Admin bisa create/edit/delete Template lewat panel, termasuk upload thumbnail.
- [ ] Admin bisa lihat & edit semua Invitation dari semua customer, termasuk toggle `is_published`.
- [ ] Admin bisa lihat daftar customer dan ubah status (misal suspend).
- [ ] Admin bisa lihat daftar Order.
- [ ] Commit: `feat: filament admin panel resources`.

---

## PHASE 6 — Hardening & Finishing

### Tugas
1. Review semua endpoint API — pastikan validasi input lengkap, tidak ada raw query rentan SQL injection (pakai Eloquent/query builder standar Laravel yang sudah aman by default, tapi cek kalau ada `DB::raw` sembarangan).
2. Pastikan file upload divalidasi tipe & ukuran di semua endpoint (`image|max:5120` minimal).
3. Tambahkan `.env.example` yang update dengan semua variabel yang dipakai project ini (jangan commit `.env` asli).
4. Buat file `README.md` di root project berisi: cara install, cara migrate+seed, daftar endpoint API (ringkas), cara akses admin panel dan kredensial default (untuk dev saja).
5. Cek ulang CORS config sudah benar untuk domain production (tanyakan ke user domain final Astro-nya kalau belum ada).
6. Jalankan `php artisan route:list` dan review tidak ada route yang ke-expose tanpa middleware yang seharusnya (khususnya endpoint customer harus `auth:sanctum`, endpoint publik memang sengaja tanpa auth).
7. Test ulang seluruh alur end-to-end secara manual: register customer → login → create invitation → admin approve (`is_published = true`) → akses publik via slug → submit RSVP → cek RSVP muncul (siapkan endpoint/cara admin melihat RSVP masuk kalau belum ada — tambahkan sebagai bagian dari `InvitationResource` Filament, misal relation manager).

### Definition of Done
- [ ] README lengkap dan bisa diikuti orang baru untuk setup dari nol.
- [ ] `.env.example` lengkap.
- [ ] Alur end-to-end lengkap sudah dites manual dan didokumentasikan hasilnya.
- [ ] Tidak ada endpoint sensitif yang bocor tanpa auth.
- [ ] Commit: `chore: hardening and documentation`.

---

## Catatan untuk Agent

- Kerjakan **satu phase penuh** sebelum mulai phase berikutnya. Jangan loncat-loncat.
- Setiap kali Definition of Done sebuah phase belum 100% terpenuhi, jangan tandai phase itu selesai — laporkan item mana yang masih gagal dan kenapa.
- Kalau menemukan keputusan desain yang tidak dijelaskan di sini (misal: nama domain production, provider storage S3 vs local, dsb), **tanyakan ke user**, jangan asumsikan sendiri lalu lanjut.
- Commit secara granular per phase (atau per sub-tugas kalau phase-nya besar), dengan pesan commit yang jelas seperti format yang sudah dicontohkan di masing-masing phase.
- Semua kode mengikuti konvensi Laravel standar (PSR-12, nama file/class sesuai konvensi Laravel).