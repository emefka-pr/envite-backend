# OVERVIEW — Wedding Invitation Platform

Ringkasan menyeluruh isi proyek, baik backend maupun frontend, beserta alur prosesnya.
Dokumen ini menggambarkan **kondisi kode saat ini**.

> **Catatan:** admin panel tidak lagi memakai Filament (dihapus pada commit
> `8556bb2`) — sekarang Inertia.js + React. Backend juga tidak lagi memakai
> Sanctum: satu-satunya API adalah endpoint tamu publik.

---

## 1. Gambaran Umum

Platform undangan pernikahan digital bertipe SaaS mini dengan **tiga peran**:

| Peran | Akses | Teknologi UI |
|---|---|---|
| **Publik** (tanpa login) | Membuka undangan via slug + token tamu, kirim RSVP, lihat buku ucapan | Astro (project terpisah) |
| **Customer** (login sesi) | Kelola 1 undangan, upload media, kelola tamu, pantau RSVP | Inertia + React |
| **Admin** (login sesi) | Kelola semua user, template, undangan, order | Inertia + React |

Arsitekturnya **dua aplikasi terpisah** yang berkomunikasi lewat REST API:

```
┌──────────────────────────┐        ┌───────────────────────────────┐
│  wed-inv-frontend        │  HTTP  │  wed-inv (Laravel 13)         │
│  Astro 7 + React 19      │ ─────► │                               │
│                          │  JSON  │  /api/*   → REST publik        │
│  Hanya halaman publik    │        │  /        → Inertia (React)    │
│  undangan (tamu)         │        │            customer + admin    │
└──────────────────────────┘        └───────────────────────────────┘
                                              │
                                              ▼
                                        MySQL (wedding_invitation_v1)
```

Customer dan admin **tidak** memakai frontend Astro. Dashboard mereka adalah halaman
Inertia yang di-render server Laravel.

---

## 2. Backend — `C:\Project\wed-inv`

### 2.1 Stack

| Lapisan | Teknologi |
|---|---|
| Bahasa / Framework | PHP 8.3 · Laravel 13 |
| Auth API | Tidak ada — satu-satunya API adalah endpoint tamu publik |
| Auth web | Session guard standar Laravel |
| UI dashboard | Inertia.js v3 + React 19 + TypeScript + Tailwind CSS v4 + Vite 8 |
| Database | MySQL (`wedding_invitation_v1`) |
| Storage | Media upload di disk yang bisa dipilih: `public` (default, `storage/app/public` via `/storage/...`) atau `r2` (Cloudflare R2 / S3-compatible). Lihat §7.1 |
| Testing | PHPUnit 12 — **162 test, 735 assertion, semuanya lulus** |

Sanctum dan Filament sudah dihapus dari dependency (`composer.json` bersih).

### 2.2 Pola arsitektur

`Route → Controller → Service → Repository` + Form Request, dengan DI singleton
di `app/Providers/AppServiceProvider.php`.

```
app/
  Http/
    Controllers/
      Api/         AuthController, InvitationPublicController, CustomerInvitationController
      Auth/        AuthenticatedSessionController, RegisteredUserController
      Customer/    DashboardController, InvitationController, GuestController, RsvpController
      Admin/       DashboardController, InvitationController, TemplateController, UserController, OrderController
      SettingsController
    Middleware/    EnsureUserIsAdmin, EnsureUserIsCustomer, HandleInertiaRequests
    Requests/      Auth/, Customer/, Admin/, Settings/  (validasi per-fitur)
    Resources/     InvitationResource (payload aman untuk publik)
  Models/          User, Template, Invitation, Guest, Rsvp, Order
  Policies/        InvitationPolicy
  Repositories/    Invitation, Guest, Rsvp, Template, User, Dashboard, AdminDashboard, Order
  Services/        Auth, Invitation, Guest, Rsvp, Template, User, Dashboard, AdminDashboard, Order
  Rules/           MusicUrl (YouTube / file audio langsung)
```

**Konvensi model (Laravel 12+):** memakai PHP attribute, bukan properti —
`#[Fillable([...])]`, `#[Hidden([...])]`, dan `protected function casts(): array`.

### 2.3 Skema database

| Tabel | Kolom penting |
|---|---|
| `users` | `name`, `email`, `password`, `role` (`admin`\|`customer`), `phone`, `status` (`active`\|`inactive`\|`suspended`) |
| `templates` | `name`, `slug`, `component_slug`, `thumbnail`, `preview_url`, `category`, `tier_id`, `status` |
| `template_tiers` | `name`, `slug`, `level` (unique), `price`, `description`, `is_active` |
| `invitations` | `user_id`, `template_id`, `slug`, nama & nickname pengantin, `akad_date/location`, `resepsi_date/location`, `location_map_url`, `cover_image`, `gallery` (JSON), `story`, `music_url`, `gift_accounts` (JSON), `gift_address`, `is_published`, `expired_at`, `view_count` |
| `guests` | `invitation_id`, `name`, `slug_code` (16 char, unique), `is_attending` |
| `rsvps` | `invitation_id`, `guest_id`, `name`, `attendance` (`hadir`\|`tidak_hadir`\|`ragu`), `guests` (1–20), `message` |
| `orders` | `user_id`, `invitation_id`, `template_id`, `tier_name`, `tier_level`, `amount`, `status`, `payment_method`, `paid_at` |

**Relasi:** `User → hasMany Invitation/Order` · `Template → hasMany Invitation` ·
`Invitation → belongsTo User/Template, hasMany Guest/Rsvp` ·
`Guest → belongsTo Invitation, hasOne Rsvp` · `Rsvp → belongsTo Invitation/Guest` ·
`Order → belongsTo User/Invitation/Template`.

**Migration:** 11 file, termasuk dua migration tambahan
`2026_10_18_000000_add_gift_fields_to_invitations_table` dan
`2026_10_18_000001_add_guests_to_rsvps_table`.

### 2.4 Seeder

`DatabaseSeeder` memanggil `TemplateSeeder` (idempotent, `updateOrCreate`) lalu membuat:

| Data | Nilai |
|---|---|
| Admin | `admin@example.com` / `password` |
| Customer | `customer@example.com` / `password` |
| Template | `classic-elegant` (Gratis), `javanese-elegant` (Exclusive Rp 250.000), `mini-game` (Signature Rp 150.000) |
| Undangan contoh | slug `budi-siti`, sudah published, lengkap dengan gift accounts |
| Tamu contoh | 6 tamu dengan `slug_code` acak |

---

## 3. Endpoint Backend

### 3.1 API publik — untuk frontend Astro (tanpa auth)

Semua endpoint ini **tidak** memerlukan login, tetapi beberapa memerlukan
**token tamu** `?to={slug_code}`.

| Method | Endpoint | Throttle | Catatan |
|---|---|---|---|
| GET | `/api` | — | health check sederhana |
| GET | `/api/invitations/{slug}?to={code}` | 60/menit | Wajib token tamu valid. Hanya undangan `is_published` dan belum expired. Menambah `view_count` |
| GET | `/api/invitations/{slug}/guest/{code}` | 60/menit | Data tamu untuk sapaan "Kepada Yth." |
| GET | `/api/invitations/{slug}/wishes?to={code}` | 60/menit | Buku ucapan dari tabel `rsvps`, max 100, terbaru dulu |
| POST | `/api/invitations/{slug}/rsvp` | **5/menit** | `name` + `attendance` + `guest_id` wajib; `attendance` harus salah satu dari 3 nilai; `guests` 1–20 (hanya dipakai saat `hadir`); `message` max 1000 |

`guest_id` divalidasi harus milik undangan tersebut — bukan sekadar `exists`, sehingga
tamu dari undangan lain tidak bisa dipakai. Endpoint ini **tidak** memerlukan `?to=`.

`InvitationResource` hanya mengekspos field aman: slug, nama pengantin, tanggal &
lokasi, map URL, cover, gallery, story, music, gift, dan `template` (hanya
`slug` + `component_slug`). **Tidak** ada `user_id`, `id` internal, atau `view_count`.

### 3.2 API auth & customer (token Sanctum)

| Method | Endpoint | Auth |
|---|---|---|
| POST | `/api/auth/register` | — |
| POST | `/api/auth/login` | — |
| POST | `/api/auth/logout` | Bearer |
| GET | `/api/auth/me` | Bearer |
| GET | `/api/customer/invitation` | Bearer |
| POST | `/api/customer/invitation` | Bearer |
| PUT | `/api/customer/invitation` | Bearer |
| POST | `/api/customer/invitation/cover` | Bearer |
| DELETE | `/api/customer/invitation/cover` | Bearer |
| POST | `/api/customer/invitation/gallery` | Bearer |
| DELETE | `/api/customer/invitation/gallery/{path}` | Bearer |

Catatan: endpoint customer ini adalah **peninggalan** dari fase REST-API. Dashboard
customer sekarang memakai Inertia, tetapi API-nya dipertahankan (dipakai test dan
masih berfungsi).

### 3.3 Halaman web Inertia

**Auth & settings (semua role terautentikasi)**

| Method | URI | Nama route |
|---|---|---|
| GET | `/` | `home` (redirect sesuai role) |
| GET/POST | `/login` | `login` |
| GET/POST | `/register` | `register` |
| POST | `/logout` | `logout` |
| GET | `/settings` | `settings.edit` |
| PUT | `/settings/profile` | `settings.profile` |
| PUT | `/settings/password` | `settings.password` |
| POST | `/auth/ping` | `auth.ping` (throttle 30/menit) |

**Customer** — middleware `auth` + `role.customer`

| Method | URI | Nama route |
|---|---|---|
| GET | `/dashboard` | `dashboard` |
| GET | `/invitation/create` | `customer.invitation.create` |
| POST | `/invitation` | `customer.invitation.store` |
| GET | `/invitation/edit` | `customer.invitation.edit` |
| PUT | `/invitation` | `customer.invitation.update` |
| PUT | `/invitation/publish` | `customer.invitation.publish` |
| POST/DELETE | `/invitation/cover` | `customer.invitation.cover(.destroy)` |
| POST | `/invitation/gallery` | `customer.invitation.gallery` |
| DELETE | `/invitation/gallery/{path}` | `customer.invitation.gallery.destroy` |
| GET/POST | `/invitation/guests` | `customer.invitation.guests(.store)` |
| DELETE | `/invitation/guests/{guest}` | `customer.invitation.guests.destroy` |
| GET | `/invitation/rsvps` | `customer.invitation.rsvps` |

**Admin** — middleware `auth` + `role.admin`, prefix `/admin`

| Method | URI | Nama route |
|---|---|---|
| GET | `/admin` | `admin.dashboard` |
| GET | `/admin/templates` | `admin.templates.index` |
| GET | `/admin/templates/create` | `admin.templates.create` |
| POST | `/admin/templates` | `admin.templates.store` |
| GET | `/admin/templates/{id}/edit` | `admin.templates.edit` |
| PUT/DELETE | `/admin/templates/{id}` | `admin.templates.update` / `.destroy` |
| GET | `/admin/invitations` | `admin.invitations.index` |
| GET | `/admin/invitations/{id}` | `admin.invitations.show` |
| PUT | `/admin/invitations/{id}/publish` | `admin.invitations.publish` |
| GET | `/admin/users` | `admin.users.index` |
| PUT | `/admin/users/{id}` | `admin.users.update` |
| PUT | `/admin/users/{id}/status` | `admin.users.status` |
| GET | `/admin/orders` | `admin.orders.index` |

Total **54 route** (tanpa vendor).

### 3.4 Struktur frontend Inertia

```
resources/js/pages/
  auth/login.tsx, register.tsx
  dashboard/index.tsx
  invitation/create.tsx, edit.tsx, guests.tsx, rsvps.tsx
  admin/dashboard.tsx, users.tsx, templates.tsx,
        templates/create.tsx, templates/edit.tsx,
        invitations.tsx, invitations/show.tsx, orders.tsx
  settings/index.tsx
```

Komponen pendukung:

```
resources/js/
  components/ui/       Input, PasswordInput, DateTimeInput, Combobox, Button, Card,
                       Badge, Alert, DropdownMenu, Label, Separator
  components/shared/   ActionMenu, Pagination, PageHeader, Sidebar, MobileSidebar,
                       Topbar, ThemeProvider
  features/            dashboard/stat-card, invitation/gift-accounts-field,
                       rsvp/{rsvp-summary,rsvp-table}, templates/{template-card,template-gallery}
  layouts/             auth-layout, dashboard-layout
  lib/                 navigation.ts (menu per role), utils.ts
```

**Konvensi UI wajib:** kolom aksi tabel memakai `ActionMenu` (satu tombol "Action"
berisi dropdown), dan field form memakai komponen `ui/` dengan prop `error` —
bukan HTML mentah dengan class hasil salin-tempel.

---

## 4. Business Rules yang Ditegakkan

1. **1 customer = 1 invitation** — dicek di `InvitationService::createForUser()`.
2. **Slug otomatis** — `Str::slug("{groom}-{bride}") + Str::random(4)`, diulang bila bentrok.
3. **Kepemilikan di level query** — `$request->user()->invitations()->first()`, bukan
   hanya pengecekan di frontend. `InvitationPolicy` menjadi lapisan kedua.
4. **Publik hanya melihat undangan yang layak** — scope `Invitation::publiclyVisible()`
   = `is_published = true` **dan** (`expired_at` null **atau** `>= hari ini`).
   Tanggal expired bersifat inklusif. Diterapkan ke `show`, `showGuest`, `showWishes`,
   dan `storeRsvp`.
5. **Token tamu wajib** — `GET /api/invitations/{slug}` dan `/wishes` menolak request
   tanpa `?to=` yang valid dengan 404 (model privasi: link undangan bersifat personal).
6. **Customer boleh publish sendiri** — `PUT /invitation/publish`; admin tetap punya
   route moderasi terpisah.
7. **Upload divalidasi** — `image|max:5120` (5 MB) di semua endpoint upload.
8. **Timezone `Asia/Jakarta`** — waktu diketik customer disimpan dan ditampilkan
   kembali apa adanya di dashboard; `InvitationResource` men-serialisasi sebagai UTC
   sehingga browser WIB menampilkan jam dinding yang sama.
9. **Template dikelompokkan per tier** — harga milik `template_tiers`
   (Gratis/Signature/Exclusive); satu order `paid` level N membuka semua template
   level ≤ N. Order `pending` dibuat otomatis saat memilih tier berbayar, dan
   pembayaran dikonfirmasi manual oleh admin.
10. **Guard rail admin** — admin tidak bisa mengubah role/status dirinya sendiri,
    tidak bisa men-demote atau men-suspend admin terakhir. Pelanggaran → error validasi
    per-field.
11. **Template tidak bisa dihapus** jika masih dipakai undangan (`TemplateService::delete`).
12. **Gift opsional** — maksimal 4 akun `{type, label?, bank_name, account_number, account_holder}`
    plus satu alamat. Baris kosong dibuang di `prepareForValidation()`. Nomor rekening
    disimpan sebagai string agar nol di depan tidak hilang.
13. **Rate limiting** — login 5/menit per email+IP, register 5/menit per IP,
    ping 30/menit, RSVP 5/menit per IP, endpoint publik 60/menit.

---

## 5. Frontend Publik — `C:\Project\wed-inv-frontend`

### 5.1 Stack

Astro 7 (adapter Node, `mode: standalone`, `prerender = false` / SSR) + React 19 +
Tailwind CSS v4 + GSAP + Motion + OGL.

### 5.2 Routing

| Route | Isi |
|---|---|
| `/` | Landing page statis ("Undangan Pernikahan Digital") |
| `/{slug}?to={kode}` | **Dispatcher undangan** — inti aplikasi |
| `/404` | Halaman tidak ditemukan |

`src/pages/[slug].astro` bekerja seperti ini:

1. Ambil `slug` dari URL dan `to` dari query. **Tanpa `to` → 404** (link wajib personal).
2. `fetchInvitation(slug, to)` → `GET /api/invitations/{slug}?to=`; gagal → 404.
3. `fetchGuest(slug, to)` → untuk nama sapaan; gagal → tetap render tanpa sapaan.
4. `getTemplate(invitation.template.component_slug)` memilih komponen dari registry.
5. Render `<Template invitation guestName guestId guestToken />` di dalam `InvitationLayout`.

### 5.3 Registry template

`src/templates/registry.ts` memetakan `component_slug` → komponen Astro. Nilai ini
**harus identik** dengan kolom `templates.component_slug` di database.

| `component_slug` | File | Karakter |
|---|---|---|
| `classic-elegant` | `classic-elegant.astro` | Alur scroll klasik, palet ivory/rose |
| `javanese-elegant` | `javanese-elegant.astro` | Sama + pembatas batik, ornamen & teks Jawa |
| `mini-game` | `mini-game.astro` | Game 2D pixel-art side-scrolling |

Fallback: bila `component_slug` tidak dikenal → `classic-elegant`.

### 5.4 Struktur template scroll (`classic-elegant` / `javanese-elegant`)

Urutan section:

```
EnvelopeOpener  →  Hero + Countdown  →  CoupleSection  →  EventDetails
   →  Story  →  GallerySection  →  MapSection  →  RsvpSection
   →  WishesSection  →  GiftSection  →  ClosingSection  (+ MusicPlayer)
```

- `EnvelopeOpener` — amplop tertutup, tamu klik "Buka Undangan", scroll terkunci
  sampai timeline GSAP selesai. Memicu event `wedding:start-music`.
- `Hero` — nama per-kata dengan `SplitText`, countdown, latar `Aurora` (OGL).
- `RsvpSection` — form nama, kehadiran (3 opsi), jumlah tamu (hanya saat hadir),
  ucapan. Kirim ke `POST /api/invitations/{slug}/rsvp`; 429 ditangani dengan pesan khusus.
- `WishesSection` — mengambil `GET .../wishes?to=`, render sebagai **teks biasa**
  (bukan HTML) agar tidak bisa injeksi, dengan state loading/empty/error + retry.
- `GiftSection` — hanya muncul bila ada `gift_accounts` atau `gift_address`;
  tombol salin nomor rekening.
- `MusicPlayer` — hanya dimuat bila `music_url` terisi.

### 5.5 Template `mini-game`

Undangan disajikan sebagai petualangan pixel-art:

1. **Character select** — Mempelai Pria / Wanita / Berdua, atau lewati langsung.
2. **Dunia** — berjalan kiri→kanan, kamera follow, parallax, partikel.
3. **7 zona:** Gerbang → Jadwal → Lokasi Acara → Kisah Kami → Buku Ucapan → Hadiah → Altar.
   Tiap zona membuka modal berisi informasi.

Kontrol: `←/→` atau `A/D` untuk jalan, `E`/`Enter` interaksi, `Esc` tutup modal,
tap-to-move di mobile, plus tombol layar sentuh.

**Aksesibilitas & fallback:**
- `prefers-reduced-motion` → redirect otomatis ke `?view=classic` sebelum paint.
- Tombol **Mode Klasik** selalu ada di HUD; `?view=classic` merender halaman scroll
  server-side lengkap.
- Modal: `role="dialog"`, focus trap, `Esc`, pengembalian fokus.
- Ada `<noscript>` fallback dan skip-link keyboard.

**Teknis:** tanpa engine game (Canvas + GSAP/Motion yang sudah ada), tanpa file audio
(Web Audio disintesis), satu loop `requestAnimationFrame` dengan pause saat modal
terbuka/tab tidak aktif, letterbox 16:9, font papan bitmap 5×7.

### 5.6 Folder penting

```
src/
  pages/[slug].astro          dispatcher undangan
  layouts/InvitationLayout.astro
  templates/                  registry + 3 template + game/ (engine mini-game)
  components/sections/        EnvelopeOpener, Countdown, Couple, EventDetails, Story,
                              Gallery, Map, Rsvp, Wishes, Gift, Closing, MusicPlayer, ShareActions
  components/reactbits/       SplitText, BlurText, Aurora, CountUp, Magnet, TiltedCard,
                              ScrollReveal, ClickSpark
  components/decorations/     JavaneseDivider
  lib/                        api.ts, format.ts, countdown.ts, motion.ts, music.ts,
                              gift.ts, clipboard.ts, envelope.ts, game-prefs.ts
```

`src/lib/api.ts` adalah **satu-satunya** jalur ke backend. Konfigurasi lewat
`PUBLIC_API_URL` (default `http://localhost:8000`).

---

## 6. Alur Proses End-to-End

### A. Customer mendaftar dan menyiapkan undangan

```
/register
   └─► POST /register (session) ─► user dibuat, role=customer, status=active
        └─► redirect /dashboard   (masih kosong, ada CTA "Create Invitation")

/invitation/create
   └─► GET templates aktif dari TemplateRepository (gratis dulu)
        └─► pilih kartu template + isi nama pengantin
             └─► POST /invitation
                  └─► slug otomatis dibuat, redirect /dashboard

/invitation/edit
   ├─ isi tanggal/lokasi akad & resepsi, story, map URL, musik (YouTube / mp3)
   ├─ upload cover           → POST /invitation/cover
   ├─ upload galeri (append) → POST /invitation/gallery
   ├─ isi rekening hadiah    → PUT /invitation
   ├─ ganti template kapan saja → PUT /invitation (template_id)
   └─ publish / unpublish    → PUT /invitation/publish

/invitation/guests
   ├─ tambah tamu → slug_code 16 char dibuat otomatis
   ├─ link per tamu: {FRONTEND_URL}/{slug}?to={slug_code}
   └─ tombol salin link ke clipboard
```

### B. Tamu membuka undangan

```
https://undangan.example.com/{slug}?to={kode}
   │
   ├─ tanpa ?to=  ─────────────────────────────► 404
   │
   ├─ Astro SSR: GET /api/invitations/{slug}?to={kode}
   │     ├─ tidak ada / belum publish / expired / token salah ──► 404
   │     └─ sukses ─► data undangan + view_count +1
   │
   ├─ GET /api/invitations/{slug}/guest/{kode}
   │     └─ nama tamu untuk sapaan "Kepada Yth."
   │
   └─ getTemplate(component_slug) ─► render template yang sesuai
```

Di dalam undangan, tamu bisa:

```
1. Buka amplop (EnvelopeOpener) → musik mulai bila music_url ada
2. Lihat pasangan, jadwal akad & resepsi, peta lokasi
3. Lihat galeri foto (lightbox)
4. Isi RSVP → POST /api/invitations/{slug}/rsvp
        └─ 201: nama, kehadiran, jumlah tamu, ucapan tersimpan
        └─ 429: pesan "terlalu banyak permintaan"
        └─ 422: error per-field ditampilkan
5. Lihat buku ucapan → GET /api/invitations/{slug}/wishes?to=
6. Salin nomor rekening hadiah
7. Bagikan link (Web Share API / WhatsApp / salin)
```

Saat RSVP masuk dengan `guest_id`, `guests.is_attending` ikut diperbarui
(`hadir` → true, `tidak_hadir` → false, `ragu` → null).

### C. Monitoring oleh customer

```
/dashboard
   └─ metrik: view_count, total RSVP, hadir / tidak hadir / ragu, total tamu hadir
      (RSVP "hadir" tanpa jumlah dihitung 1 orang)

/invitation/rsvps?attendance={hadir|tidak_hadir|ragu}
   └─ tabel 15 per halaman + filter + ringkasan
      query selalu dari undangan milik user login → tidak bisa lihat RSVP orang lain
```

### D. Admin

```
/admin
   └─ metrik: total customer, total undangan, published, pending order, revenue

/admin/users
   ├─ lihat SEMUA akun (admin + customer) beserta role & status
   ├─ edit nama/email/phone, ganti role, reset password (opsional)
   └─ guard: tidak bisa ubah role/status sendiri, tidak bisa
             demote/suspend admin terakhir

/admin/templates
   ├─ list + tombol "New Template" → /admin/templates/create
   ├─ edit → /admin/templates/{id}/edit
   ├─ upload thumbnail (disimpan di storage/app/public/template-thumbnails)
   └─ component_slug WAJIB sama dengan folder template di Astro
      (delete ditolak bila template masih dipakai undangan)

/admin/invitations
   ├─ list semua undangan semua customer + filter published/draft
   ├─ toggle publish/unpublish (moderasi)
   └─ "View details" → /admin/invitations/{id}
         └─ data undangan + customer + jumlah tamu diundang
            + seluruh RSVP (filter + pagination) + ringkasan

/admin/orders
   └─ read-only, filter status pending/paid/failed/expired
```

### E. Ringkasan alur data

```
Customer (Inertia) ──PUT /invitation──► MySQL invitations
                                              │
Admin (Inertia) ──PUT /admin/invitations/{id}/publish──┘
                                              │
                                              ▼
                          GET /api/invitations/{slug}?to=
                                              │
                                              ▼
                              Astro frontend (template sesuai slug)
                                              │
                                  POST .../rsvp ──► MySQL rsvps
                                              │
                          ┌───────────────────┴───────────────────┐
                          ▼                                       ▼
              Customer /invitation/rsvps              Admin /admin/invitations/{id}
```

---

## 7. Setup & Menjalankan

### Backend

```bash
cd C:\Project\wed-inv
composer install
cp .env.example .env
php artisan key:generate
# sesuaikan DB_CONNECTION / DB_DATABASE=wedding_invitation_v1 / DB_USERNAME / DB_PASSWORD
php artisan migrate --seed
php artisan storage:link

npm install
npm run dev        # Vite + php artisan serve bersamaan
# atau terpisah:
php artisan serve  # http://localhost:8000
npm run dev:vite
```

### 7.1 Media storage (opsional: Cloudflare R2)

Semua gambar upload (cover, galeri, thumbnail template) ditulis ke disk
`config('filesystems.media_disk')`, jadi pindah storage tidak perlu ubah kode.
Default `MEDIA_DISK=public` — tidak ada yang berubah untuk instalasi biasa.

Untuk memakai R2:

1. Buat bucket di Cloudflare R2, aktifkan akses publik lewat custom domain
   (mis. `media.example.com`). Jangan pakai `r2.dev` di production.
2. Buat API token R2 (Access Key ID + Secret Access Key).
3. Isi `.env`:

   ```env
   MEDIA_DISK=r2
   R2_ACCESS_KEY_ID=...
   R2_SECRET_ACCESS_KEY=...
   R2_BUCKET=wedinv-media
   R2_ENDPOINT=https://<account_id>.r2.cloudflarestorage.com
   R2_URL=https://media.example.com
   R2_USE_PATH_STYLE_ENDPOINT=false
   ```

4. Pindahkan file lama (tidak wajib kalau data masih kosong):

   ```bash
   php artisan media:sync --from=public --to=r2 --dry-run   # lihat dulu
   php artisan media:sync --from=public --to=r2
   ```

Catatan: R2 tidak mendukung ACL per objek, jadi akses publik diatur di level
bucket/custom domain, bukan di config disk. `php artisan test` selalu memakai
disk `public` (lihat `phpunit.xml`) sehingga tidak pernah menghubungi bucket.

> **Jangan pakai `r2.dev` untuk produksi.** Selain di-rate-limit Cloudflare,
> domain `*.r2.dev` di-*hijack* DNS oleh Internet Positif di Indonesia: resolver
> (termasuk 1.1.1.1 dan 8.8.8.8) mengembalikan `internetpositif*.firstmedia.com`
> sehingga request gambar timeout. Pakai custom domain yang terpasang di
> Cloudflare sebagai `R2_URL`.

> **Menghapus objek tidak menghapus cache edge.** Response membawa
> `Cache-Control: immutable`, jadi Cloudflare menyimpan salinan hingga 1 tahun:
> setelah `delete()`, URL lama masih bisa diakses dari cache. Aplikasi tidak lagi
> menautkannya (path dihapus dari database) dan nama file acak 40 karakter, tapi
> kalau butuh benar-benar hilang, purge URL tersebut lewat Cloudflare API.

### 7.2 Purge cache saat foto dihapus (opsional)

Kalau ingin foto yang dihapus langsung hilang dari edge, aktifkan purge otomatis:

1. Cloudflare → **My Profile → API Tokens → Create Token**.
2. Permission: **Zone → Cache Purge → Purge**. Zone Resources: `emefka-app.my.id`.
3. Ambil **Zone ID** dari dashboard domain → **Overview** (kolom kanan).
4. Isi `.env` lalu `php artisan config:clear`:

   ```env
   CLOUDFLARE_ZONE_ID=<zone id>
   CLOUDFLARE_CACHE_PURGE_TOKEN=<token>
   ```

Kalau dua variabel itu kosong, fitur nonaktif dan tidak ada request keluar sama
sekali. Purge bersifat *best effort*: kalau Cloudflare menolak atau timeout,
penghapusan file dan kolom database tetap berhasil — kegagalannya hanya dicatat
di log (`Cloudflare cache purge rejected/failed`).

### Frontend

```bash
cd C:\Project\wed-inv-frontend
npm install
cp .env.example .env     # PUBLIC_API_URL=http://localhost:8000
npm run dev              # http://localhost:4321
```

### Perintah lain

| Perintah | Fungsi |
|---|---|
| `php artisan test` | Semua test (149 test / 651 assertion, lulus) |
| `./vendor/bin/pint --dirty` | Format PHP |
| `npm run build` | Build asset Inertia |
| `npm run lint` | ESLint `resources/js` |
| `php artisan route:list --except-vendor` | Daftar route |
| `php artisan media:sync --from=public --to=r2 [--dry-run]` | Copy media lama ke disk baru (lihat §7.1) |
| `php artisan images:reprocess [--dry-run]` | Konversi file lama ke WebP **dan** perbarui path di database |
| `npm run astro check` | Type-check frontend |

### Kredensial dev

| Role | Email | Password |
|---|---|---|
| Admin | `admin@example.com` | `password` |
| Customer | `customer@example.com` | `password` |

Login admin → `/admin` · login customer → `/dashboard`.
Undangan contoh: `http://localhost:4321/budi-siti?to={slug_code tamu di seeder}`.

### Variabel environment penting

| Variabel | Fungsi |
|---|---|
| `APP_TIMEZONE` | `Asia/Jakarta` (default) |
| `FRONTEND_URL` | Basis URL Astro, dipakai menyusun link share tamu |
| `PUBLIC_API_URL` (frontend) | Basis URL backend |
| `SANCTUM_STATEFUL_DOMAINS` | Untuk endpoint API bertoken |
| CORS (`config/cors.php`) | `APP_URL` + `http://localhost:4321` + placeholder `https://namadomain.com` |

---

## 8. Status Fitur

### Sudah selesai

- [x] Skema database + model + relasi + seeder
- [x] Auth web (login/register/logout) dengan session
- [x] API publik undangan + token tamu + rate limit
- [x] Upload cover, foto mempelai & galeri (termasuk hapus)
- [x] Dashboard customer (metrik + publish sendiri)
- [x] CRUD undangan + ganti template kapan saja
- [x] Manajemen tamu + link share per tamu
- [x] Monitoring RSVP (customer & admin) dengan filter + pagination
- [x] Admin panel Inertia: dashboard, users, templates, invitations, orders
- [x] Settings (profil + ganti password)
- [x] Rekening hadiah (gift accounts + alamat)
- [x] Invitation lifecycle (publish + expiry + jumlah tamu RSVP)
- [x] Frontend Astro: 3 template, envelope, countdown, galeri, RSVP, buku ucapan
- [x] Mini-game pixel-art dengan fallback klasik
- [x] Audit log admin (`admin_audit_logs` + halaman `/admin/audit-logs`)
- [x] Security headers global (CSP, Referrer-Policy, HSTS, X-Content-Type-Options, X-Frame-Options, Permissions-Policy)
- [x] Deployment runbook + contoh Supervisor/Nginx + backup database
- [x] CI pipeline (`.github/workflows/ci.yml`)
- [x] 270 test lulus (1166 assertion)

### Notifikasi & expiry lifecycle

- [x] Notifikasi email queued: RSVP baru ke owner, publish confirmation, pengingat H-7 expiry, order pending ke admin
- [x] Customer bisa mengedit `expired_at`; publish mengisi otomatis `resepsi_date + 30 hari` bila kosong
- [x] Command `invitations:remind-expiring` (harian 08:00, idempoten per hari)
- [x] Admin dashboard menampilkan invitation yang akan berakhir dalam 7 hari
- [x] 281 test lulus (1200 assertion)

### Export & QRIS

- [x] Export CSV tamu dan RSVP (UTF-8 BOM, ownership enforced, tombol di header halaman)
- [x] Upload QRIS (`gift_qris_image`, pola `uploadCover`, ganti menghapus file lama)
- [x] API publik mengekspos `gift_qris_image` sebagai URL absolut / null
- [x] 291 test lulus (1239 assertion)

### Strategi pembayaran manual (sementara, tanpa gateway)

- Template gratis (`price = 0`): customer bisa publish langsung.
- Template berbayar: customer memilih template → sistem membuat satu `orders` status `pending` → admin konfirmasi pembayaran manual (transfer, dsb.) di `/admin/orders` → status `paid` → customer bisa publish.
- Admin punya override publish manual (`PUT /admin/invitations/{id}/publish`) untuk kebutuhan operasional.
- Seluruh tindakan sensitif admin (user, order, publish, template, tier, wish) dicatat di `admin_audit_logs`.

### Belum dikerjakan / diketahui terbatas

- [ ] **Integrasi payment gateway** — order masih dikonfirmasi manual oleh admin
      (`PUT /admin/orders/{order}/status`). `task-feature/order-feature.md` menunggu
      keputusan provider.
- [ ] **Field profil tambahan di API** — `groom_instagram`, `bride_instagram`,
      `milestones`, `max_guests`, `game_map_url`. Mini-game memakai fallback/placeholder.
- [ ] **Realtime RSVP** — ditunda.
- [ ] **2FA admin** — ditunda.

---

## 9. Peta Test

`php artisan test` — 291 test, 1239 assertion.

| File | Cakupan |
|---|---|
| `tests/Feature/InvitationTest.php` | API publik: field aman, token tamu, publish/expiry, RSVP (validasi + rate limit), `view_count`, `/wishes`, serialisasi waktu |
| `tests/Feature/Customer/CustomerDashboardTest.php` | Halaman Inertia customer: dashboard, create, edit, ganti template, upload |
| `tests/Feature/Customer/InvitationMediaTest.php` | Hapus cover & hapus satu foto galeri (termasuk penolakan lintas undangan) |
| `tests/Feature/MediaStorageTest.php` | Disk media configurable: upload ke disk aktif, URL absolut di API publik, `media:sync` (copy/skip/dry-run), purge cache Cloudflare (aktif/nonaktif/chunking/gagal) |
| `tests/Feature/ReprocessImagesTest.php` | `images:reprocess`: path cover/galeri/thumbnail ikut diperbarui, tidak menimpa `.webp` milik baris lain, dry-run tidak mengubah apa pun |
| `tests/Feature/Customer/GuestTest.php` | CRUD tamu + link share |
| `tests/Feature/Customer/RsvpTest.php` | Halaman RSVP customer: filter, pagination, ringkasan, isolasi kepemilikan |
| `tests/Feature/Admin/AdminPanelTest.php` | Akses admin, kelola user (guard rail), template, undangan, detail RSVP |
| `tests/Feature/Admin/AuditLogTest.php` | Audit log admin: akses halaman, pencatatan aksi sensitif, tidak menyimpan password |
| `tests/Feature/SecurityHeadersTest.php` | Header CSP/Referrer-Policy/HSTS/X-Content-Type-Options/X-Frame-Options pada web & API |
| `tests/Feature/NotificationTest.php` | Notifikasi queued (RSVP baru, publish, order pending, reminder expiry) + customer expiry lifecycle |
| `tests/Feature/Customer/CsvExportTest.php` | CSV export tamu & RSVP (header, BOM, ownership, 404 tanpa invitation) |
| `tests/Feature/Customer/GiftQrisTest.php` | Upload/ganti/hapus QRIS, validasi image, API publik `gift_qris_image` |
| `tests/Feature/TemplateDeletionTest.php` | Template dipakai undangan tidak bisa dihapus |
| `tests/Feature/Auth/LoginTest.php` · `RegisterTest.php` · `AuthTest.php` | Login/register web, status non-aktif ditolak |
| `tests/Feature/SettingsTest.php` | Update profil & ganti password |

---

## 10. Dokumen Terkait

| File | Isi | Catatan |
|---|---|---|
| `README.md` | Ringkasan backend + cara menjalankan | Akurat |
| `docs/PROJECT_CONTEXT.md` | Konteks teknis mendalam | Akurat |
| `AGENTS.md` | Aturan kerja agent + konvensi UI | Akurat |
| `TASK.md` | Instruksi awal Phase 0–6 | Historis (masih menyebut Filament) |
| `task-feature/*.md` | Spec per fitur | Akurat, ditulis sebelum implementasi |
| `docs/OVERVIEW.md` | **Dokumen ini** — ringkasan menyeluruh | Paling akurat saat ini |
| `docs/DEPLOYMENT.md` | Runbook production (release, queue, scheduler, backup/restore, Nginx, Supervisor) | Akurat |
| `wed-inv-frontend/README.md` | Dokumentasi frontend lengkap | Akurat |
| `wed-inv-frontend/AGENTS.md` | Aturan kerja agent frontend | Akurat |

> `.gitignore` sudah tidak meng-exclude `AGENTS.md`, `docs/`, atau `task-feature/`,
> jadi seluruh dokumen konteks ikut ter-clone.
