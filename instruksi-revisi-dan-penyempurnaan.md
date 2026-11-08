# Instruksi Revisi & Penyempurnaan — Wedding Invitation Platform

Dokumen ini untuk agentic coding tool. Isinya hasil review terhadap `OVERVIEW.md` (kondisi kode saat ini) dan daftar perbaikan berurutan prioritas.

- Backend: `C:\Project\wed-inv` (Laravel 13 + Inertia). Tag tugas: **[BE]**
- Frontend publik: `C:\Project\wed-inv-frontend` (Astro 7 + React 19). Tag tugas: **[FE]**

---

## Aturan Kerja Agent (wajib dibaca)

1. Baca `OVERVIEW.md` dulu sebelum mulai. Dokumen itu adalah acuan kondisi kode saat ini.
2. Kerjakan **per phase, berurutan** (R1 → R9). Jangan lompat. Selesaikan Definition of Done (DoD) sebuah phase sebelum lanjut.
3. Tugas bertanda **(VERIFY)** berasal dari kesimpulan review atas dokumen, bukan atas kode. **Langkah pertama: periksa perilaku sebenarnya di kode dan buktikan dengan test yang gagal.** Kalau ternyata tidak bermasalah, laporkan ke user dan lewati perbaikannya.
4. Setiap perubahan **wajib disertai test** (PHPUnit untuk backend, Vitest/Playwright untuk frontend setelah R8). Sebelum commit, jalankan:
   - Backend: `php artisan test`, `./vendor/bin/pint --dirty`, `npm run lint`
   - Frontend: `npm run astro check`
5. Perubahan yang mengubah kontrak API (R1, R6.3) menyentuh **dua repo sekaligus**. Kerjakan backend dan frontend dalam satu rangkaian, jangan biarkan salah satunya tertinggal.
6. Tugas bertanda **(TANYA USER)** membutuhkan keputusan produk. Jangan asumsikan, berhenti dan tanyakan.
7. Konvensi yang sudah ada tetap dipakai: pola Route → Controller → Service → Repository + Form Request, `ActionMenu` untuk kolom aksi tabel, komponen `ui/` dengan prop `error`, `src/lib/api.ts` sebagai satu-satunya jalur frontend ke backend.
8. Commit granular per sub-tugas dengan format Conventional Commits.

## Ringkasan Prioritas

| Phase | Isi | Tingkat |
|---|---|---|
| R1 | Keamanan RSVP (identifikasi tamu, duplikat, throttle) | Kritikal |
| R2 | Gating template premium & aturan publish | Kritikal |
| R3 | Timezone (WIB/WITA/WIT) | Kritikal |
| R4 | Password reset & pembersihan API peninggalan | Penting |
| R5 | Kebersihan repo & dokumentasi | Penting |
| R6 | Fitur produk inti (orang tua, tamu massal + WhatsApp, tracking buka, moderasi, preview draft) | Penting |
| R7 | Optimasi gambar | Penting |
| R8 | Kualitas frontend (test, OG tags, privasi token) | Penting |
| R9 | Operasional & privasi data | Menengah |
| Backlog | Saran tambahan | Opsional |

---

## PHASE R1 — Keamanan & Integritas RSVP

### R1.1 Identifikasi tamu lewat token, bukan `guest_id` (VERIFY) [BE][FE]

**Masalah:** `POST /api/invitations/{slug}/rsvp` menerima `guest_id` dan tidak memerlukan `?to=`. Jika `guest_id` adalah ID auto-increment, siapa pun yang tahu slug bisa menebak ID dan mengirim RSVP atas nama tamu lain (termasuk mengubah `guests.is_attending`).

**Tugas:**
1. Tulis test yang membuktikan: request RSVP dengan `guest_id` tebakan (tanpa token) berhasil. Kalau test ini lolos, masalahnya nyata.
2. Ubah kontrak: RSVP wajib menyertakan `to` (= `guests.slug_code`) pada body. Backend me-resolve tamu lewat `$invitation->guests()->where('slug_code', $to)`. Kode tidak valid atau milik undangan lain → 404.
3. Hapus `guest_id` dari input yang diterima (abaikan jika dikirim). `rsvps.guest_id` tetap diisi dari hasil resolve.
4. [FE] `RsvpSection` mengirim `guestToken` (sudah tersedia sebagai prop) sebagai `to`, bukan `guestId`. Update `src/lib/api.ts`.
5. Update dokumentasi endpoint di OVERVIEW/README.

**DoD:**
- [ ] RSVP tanpa `to` valid ditolak (404).
- [ ] `to` milik undangan lain ditolak.
- [ ] `guest_id` di payload diabaikan (test eksplisit).
- [ ] Alur RSVP end-to-end dari frontend tetap berjalan.
- [ ] Commit: `fix(rsvp): identify guest by slug_code instead of guest_id`.

### R1.2 Satu RSVP per tamu [BE]

**Tugas:**
1. Periksa data existing: apakah ada tamu dengan lebih dari satu RSVP? Tulis data migration yang mempertahankan RSVP terbaru per tamu.
2. Tambahkan unique index pada `rsvps.guest_id`.
3. Ubah perilaku: pengiriman kedua dari tamu yang sama **memperbarui** RSVP yang ada (upsert), bukan membuat baris baru. Response `200` untuk update, `201` untuk create. Frontend menampilkan pesan "Jawaban Anda diperbarui" pada update.
4. `guests.is_attending` ikut diperbarui seperti sebelumnya.

**DoD:**
- [ ] Dua kali submit dari tamu yang sama menghasilkan 1 baris RSVP dengan data terbaru.
- [ ] Migration aman dijalankan di database yang sudah berisi data.
- [ ] Commit: `feat(rsvp): one rsvp per guest with upsert`.

### R1.3 Kunci throttle berbasis tamu (VERIFY) [BE]

**Masalah:** Throttle RSVP 5/menit **per IP** bisa memblokir tamu sah yang berbagi IP (WiFi venue, CGNAT operator seluler).

**Tugas:**
1. Ubah `RateLimiter::for('rsvp')`: batas utama per `slug_code` (misal 5/menit), ditambah batas IP yang lebih longgar (misal 60/menit) sebagai pengaman bot.
2. Tinjau endpoint publik lain (60/menit per IP): pertimbangkan kunci `slug_code` bila tersedia.

**DoD:**
- [ ] Dua tamu berbeda dari IP yang sama tidak saling memblokir (test).
- [ ] Satu tamu yang spam tetap terkena 429.
- [ ] Commit: `fix(throttle): key rsvp rate limit by guest token`.

---

## PHASE R2 — Gating Template Premium & Aturan Publish

**Masalah:** `is_premium` hanya informasi tampilan, dan customer bisa publish sendiri, sehingga template berbayar bisa dipakai gratis.

### R2.1 Aturan publish di server [BE]

**Tugas:**
1. **(TANYA USER)** Konfirmasi aturan: template premium tidak bisa dipublish kecuali ada `orders` berstatus `paid` untuk undangan itu. Admin boleh override (publish manual).
2. Implementasikan di `InvitationService::publish()` (bukan di controller). Pelanggaran → error validasi yang jelas ("Template premium memerlukan pembayaran").
3. Jika customer mengganti template ke premium saat undangan sudah published tanpa order paid → otomatis unpublish dan beri notifikasi di dashboard.
4. Dashboard customer: tampilkan alasan publish diblokir dan placeholder CTA pembayaran.

### R2.2 Alur pembayaran manual sementara [BE]

Karena payment gateway belum diputuskan, buat jembatan minimal:
1. Saat customer memilih template premium, buat `orders` berstatus `pending` (satu per undangan+template, jangan duplikat).
2. Admin dapat menandai order `paid` (mengisi `paid_at`, `payment_method`) dan `failed`/`expired` dari `/admin/orders`. Gunakan `ActionMenu`.
3. Marking `paid` membuka gating R2.1.
4. Catat bahwa integrasi gateway nanti hanya menggantikan langkah "admin menandai paid".

**DoD:**
- [ ] Publish template premium tanpa order paid ditolak (customer), diizinkan (admin).
- [ ] Order `pending` otomatis dibuat tanpa duplikasi.
- [ ] Admin dapat menandai order paid dan setelahnya customer bisa publish.
- [ ] Test untuk tiga skenario di atas, termasuk ganti template ke premium saat sudah published.
- [ ] Commit: `feat(orders): premium gating and manual payment confirmation`.

---

## PHASE R3 — Timezone

### R3.1 Verifikasi perilaku saat ini (VERIFY) [BE][FE]

**Masalah:** Waktu disimpan sebagai jam dinding lalu diserialisasi sebagai UTC "agar browser WIB menampilkan jam yang sama". Ini rapuh untuk tamu dengan zona perangkat berbeda, dan salah untuk acara di WITA/WIT.

**Tugas:**
1. Tulis test/skenario yang menunjukkan: dengan browser/perangkat di zona selain WIB, jam akad dan countdown tampil salah.
2. Laporkan hasilnya ke user sebelum mengubah apa pun.

### R3.2 Perbaikan [BE][FE]

**Pendekatan yang disarankan** (minim migrasi data):
1. Tambahkan kolom `invitations.timezone` (string, default `Asia/Jakarta`; pilihan: `Asia/Jakarta`, `Asia/Makassar`, `Asia/Jayapura`).
2. Data waktu existing tetap berupa jam dinding di zona undangan (tidak perlu konversi).
3. `InvitationResource` menyerialisasi tanggal sebagai **ISO 8601 dengan offset yang benar** berdasarkan `timezone` undangan (contoh: `2026-12-12T08:00:00+08:00`), dan menyertakan field `timezone`.
4. [FE] Semua format tanggal memakai `Intl.DateTimeFormat` dengan `timeZone: invitation.timezone` secara eksplisit, dan menampilkan label zona (WIB/WITA/WIT). Countdown dihitung dari instant absolut, bukan dari jam dinding lokal browser.
5. Form edit customer: tambahkan pilihan zona waktu.

**DoD:**
- [ ] Undangan WITA menampilkan jam yang sama di browser WIB, WITA, dan zona asing (test dengan `TZ` berbeda).
- [ ] Countdown akurat di semua zona.
- [ ] Data existing tampil tidak berubah untuk undangan WIB.
- [ ] Commit: `fix(timezone): explicit per-invitation timezone with offset-aware serialization`.

---

## PHASE R4 — Kelengkapan Auth & Pembersihan API

### R4.1 Lupa password [BE]
1. Implementasikan alur bawaan Laravel (Password Broker): halaman Inertia `auth/forgot-password.tsx` dan `auth/reset-password.tsx`, link "Lupa password?" di halaman login.
2. Throttle 5/menit per email+IP. Pesan respons tidak boleh membocorkan apakah email terdaftar.
3. Konfigurasi mail lewat `.env` (dokumentasikan di `.env.example`; gunakan driver `log` untuk dev).
4. **(TANYA USER)** Apakah verifikasi email juga diinginkan? Jika ya, kerjakan sebagai sub-tugas terpisah.

### R4.2 API peninggalan [BE]
1. **(TANYA USER)** Apakah ada rencana aplikasi mobile atau klien lain yang memakai `/api/auth/*` dan `/api/customer/*`?
2. Jika **tidak**: hapus route, controller, form request, dan test terkait; hapus `HasApiTokens`/Sanctum bila tidak dipakai lagi. API publik tamu (`/api/invitations/*`) tetap.
3. Jika **ya**: pertahankan, tapi pastikan semua endpoint punya throttle (termasuk `register`/`login` API) dan dokumentasikan sebagai API v1 yang didukung.

**DoD:**
- [ ] Alur lupa password teruji end-to-end (request → email/log → reset → login).
- [ ] Keputusan API peninggalan dieksekusi dan test tetap hijau.
- [ ] Commit: `feat(auth): password reset flow`, `refactor(api): remove legacy token endpoints` (atau `chore(api): document and throttle legacy endpoints`).

---

## PHASE R5 — Kebersihan Repo & Dokumentasi

**Tugas:**
1. [BE] Keluarkan `/AGENTS.md`, `/docs`, `/task-feature` dari `.gitignore`. **Sebelum commit**, pindai isinya untuk rahasia (password, API key, token). Hanya commit bila bersih.
2. Pindahkan `OVERVIEW.md` ke `docs/OVERVIEW.md`.
3. Perbarui `README.md` dan `docs/PROJECT_CONTEXT.md`: hapus semua rujukan Filament, ganti dengan Inertia.
4. Pastikan `.env.example` (kedua repo) lengkap dan tanpa nilai rahasia.
5. [FE] Isi `AGENTS.md` frontend (saat ini masih template default Astro). Minimal memuat: aturan sinkron `component_slug` dengan registry, `api.ts` sebagai satu-satunya jalur API, aturan animasi (`client:visible`, reduced-motion, cleanup), kewajiban fallback untuk fitur WebGL, dan perintah test.
6. Tambahkan bagian "Cara menjalankan" yang konsisten di kedua README.

**DoD:**
- [ ] Clone bersih dari repo berisi semua dokumen konteks.
- [ ] Tidak ada rujukan Filament yang tersisa (`grep -ri filament`).
- [ ] Commit: `docs: track project docs and update stale references`.

---

## PHASE R6 — Fitur Produk Inti

### R6.1 Data profil pasangan [BE][FE]
Prioritas **tinggi**: hampir semua undangan Indonesia mencantumkan nama orang tua.

1. Migration: `groom_parents`, `bride_parents` (text, nullable; format bebas misal "Putra dari Bapak X & Ibu Y"), `venue_name` (string nullable). Opsional kemudian: `groom_instagram`, `bride_instagram`.
2. Form Request + form edit customer + `InvitationResource`.
3. [FE] Tampilkan di `CoupleSection` dan `EventDetails` **hanya bila terisi**. Ganti placeholder di template `mini-game` dengan data nyata (fallback tetap ada bila kosong).

**DoD:** field tersimpan, tampil di 3 template, tidak ada section kosong bila field null. Commit: `feat(invitation): parents and venue fields`.

### R6.2 Tamu massal & kirim lewat WhatsApp [BE]
1. Halaman `/invitation/guests`: tambah **impor massal** (tempel daftar nama satu per baris, maks 500; trim, buang baris kosong dan duplikat; tampilkan pratinjau sebelum simpan). Opsional: impor CSV (`nama,telepon`).
2. Migration: `guests.phone` (string nullable). Normalisasi nomor (`08…` → `628…`).
3. Tombol per tamu **"Kirim WhatsApp"** yang membuka `https://wa.me/{phone}?text={pesan}` (jika tanpa nomor, `https://wa.me/?text=…`). Pesan default berbahasa Indonesia memuat nama tamu dan link personal; template pesan dapat diedit customer (disimpan di undangan).
4. `ActionMenu` dipakai untuk aksi per baris.

**DoD:** impor 100 nama < 2 detik, link WA benar ter-encode, duplikat nama ditangani, test untuk normalisasi nomor dan batas 500. Commit: `feat(guests): bulk import and whatsapp share`.

### R6.3 Pelacakan "undangan sudah dibuka" [BE][FE]

**Masalah:** `view_count` naik di setiap render SSR (refresh, bot pratinjau link WhatsApp), jadi angkanya menyesatkan. Catatan: pada SSR, User-Agent yang dilihat Laravel adalah milik server Astro, bukan tamu, sehingga deteksi bot di backend tidak akan bekerja.

**Tugas:**
1. Hapus increment `view_count` dari `GET /api/invitations/{slug}`.
2. Endpoint baru `POST /api/invitations/{slug}/opened` (body: `to`), dipanggil frontend **saat tamu menekan "Buka Undangan"** (bot tidak melakukan interaksi ini). Throttle per `slug_code`.
3. Migration: `guests.first_opened_at`, `guests.last_opened_at`, `guests.open_count`. Endpoint mengisi `first_opened_at` sekali, memperbarui `last_opened_at`, menaikkan `open_count`; `invitations.view_count` = jumlah tamu unik yang pernah membuka.
4. Halaman tamu customer: kolom status "Sudah dibuka / Belum" + waktu buka pertama; filter belum dibuka (berguna untuk pengingat).
5. Dashboard: metrik "dibuka X dari Y tamu".

**DoD:** refresh dan crawler pratinjau tidak menambah hitungan; membuka amplop mencatat sekali per tamu; test untuk idempoten dan token salah. Commit: `feat(tracking): per-guest open tracking via envelope beacon`.

### R6.4 Moderasi ucapan [BE]
1. Migration: `rsvps.is_hidden` boolean default false.
2. Aksi "Sembunyikan/Tampilkan ucapan" di `/invitation/rsvps` (customer, hanya miliknya) dan di detail admin.
3. `GET .../wishes` memfilter `is_hidden = false`. RSVP tetap dihitung di statistik.

**DoD:** ucapan tersembunyi tidak muncul di buku ucapan publik; customer lain tidak bisa menyembunyikan ucapan bukan miliknya (test). Commit: `feat(rsvp): hide wishes moderation`.

### R6.5 Preview draft untuk customer [BE][FE]

**Masalah:** Undangan yang belum published tidak bisa dibuka lewat API publik, jadi customer tidak bisa melihat hasilnya sebelum publish.

**Tugas:**
1. Tombol "Preview" di dashboard menghasilkan URL frontend dengan token preview berumur pendek (misal 1 jam), ditandatangani dengan HMAC (`APP_KEY`) berisi slug+kedaluwarsa.
2. `GET /api/invitations/{slug}?preview={token}` melewati syarat published/token tamu **hanya** bila tanda tangan valid dan belum kedaluwarsa. Tidak menambah hitungan buka.
3. [FE] Mode preview: nama tamu "Nama Tamu", banner "Mode Preview", tombol RSVP dinonaktifkan agar tidak mengotori data.

**DoD:** preview bekerja untuk draft, token kedaluwarsa/dimodifikasi ditolak, preview tidak bisa dipakai membuka undangan milik customer lain (test). Commit: `feat(preview): signed draft preview`.

---

## PHASE R7 — Optimasi Gambar [BE]

**Tugas:**
1. `composer require intervention/image` (v3). Buat `app/Services/ImageUploadService.php`.
2. Pipeline: validasi dimensi minimum (misal 400px) dan maksimum piksel (cegah dekompresi bom), auto-orient berdasarkan EXIF, **strip EXIF** (foto dari HP bisa memuat koordinat GPS), resize (cover maks 1600px lebar, galeri maks 1200px, tanpa upscale), konversi ke WebP kualitas ~80.
3. Pakai service ini di upload cover dan galeri (controller Inertia, dan API peninggalan bila dipertahankan).
4. Batasi jumlah foto galeri (misal maks 12, **TANYA USER** angka finalnya).
5. Opsional: artisan command `images:reprocess` untuk gambar existing.
6. Simpan lewat `Storage` facade agar nanti bisa pindah ke S3/R2 tanpa ubah kode.

**DoD:** file hasil upload jauh lebih kecil dari aslinya, tanpa EXIF GPS (test), upload kecil tidak di-upscale, batas jumlah galeri ditegakkan. Commit: `feat(media): image optimization pipeline`.

---

## PHASE R8 — Kualitas Frontend [FE]

### R8.1 Test
1. Tambahkan Vitest untuk `src/lib/*` (`format`, `countdown`, `api` termasuk penanganan 404/429/422, fallback `registry`).
2. Playwright smoke test dengan API dimock: buka undangan → buka amplop → kirim RSVP → lihat ucapan; plus uji `?view=classic` untuk mini-game.
3. Lighthouse CI (mobile): Performance ≥ 75, tidak ada regresi besar CLS; catat ukuran bundle JS sebagai baseline.

### R8.2 Meta & privasi token
1. **OG tags** (SSR): `og:title` ("Undangan Pernikahan {mempelai pria} & {mempelai wanita}"), `og:description` (tanggal), `og:image` (cover, URL absolut). Ini yang tampil saat link dibagikan di WhatsApp.
2. `<meta name="robots" content="noindex,nofollow">` pada halaman undangan; jangan masuk sitemap.
3. Token tamu ada di query string. Cegah kebocoran lewat `Referer`: set `Referrer-Policy: strict-origin-when-cross-origin` (atau `no-referrer`) dan `rel="noopener noreferrer"` pada semua link eksternal (Google Maps, dsb).

**DoD:** test lulus di CI lokal, pratinjau link menampilkan judul dan gambar, link eksternal tidak membawa token di Referer. Commit: `test(frontend): unit, smoke and lighthouse` dan `feat(seo): og tags, noindex and referrer policy`.

---

## PHASE R9 — Operasional & Privasi Data

1. **CORS dari env.** Ganti placeholder `https://namadomain.com` di `config/cors.php` dengan `CORS_ALLOWED_ORIGINS` (daftar dipisah koma) di `.env`.
2. **Log tanpa token.** Pastikan log aplikasi dan access log web server tidak mencatat query string `?to=` (di Nginx, log `$uri` bukan `$request_uri`). Dokumentasikan di README bagian deploy.
3. **Retensi data.** **(TANYA USER)** tentukan kebijakan: berapa hari setelah `expired_at` data tamu, RSVP, dan media dihapus atau dianonimkan (data pribadi dan nomor rekening tersimpan). Implementasikan sebagai artisan command terjadwal (`routes/console.php`) dengan opsi `--dry-run`.
4. **Pemantauan error** (opsional): Sentry untuk kedua repo, dengan scrubbing parameter `to`.
5. **Backup.** Tambahkan bagian "Backup & Disaster Recovery" di README: dump database terjadwal dan backup `storage/app/public`.
6. Tambahkan health check `/up` (bawaan Laravel) untuk monitoring uptime.

**DoD:** tidak ada domain placeholder tersisa, command retensi teruji dengan `--dry-run`, README memuat panduan deploy, log, dan backup. Commit: `chore(ops): env-driven cors, retention command and deploy docs`.

---

## Backlog — Saran Tambahan (opsional, urut nilai kasar)

1. **Batas tamu per undangan tamu** (`guests.max_pax`): "Undangan ini untuk 2 orang"; input jumlah tamu di RSVP dibatasi oleh kuota ini. (Menggantikan rencana `max_guests`.)
2. **Batas waktu RSVP** (`invitations.rsvp_deadline`): setelah lewat, form dinonaktifkan dengan pesan sopan.
3. **Add to Calendar** (.ics dan link Google Calendar) di `EventDetails`, memakai zona waktu dari R3.
4. **Auto-set `expired_at`**: saat publish, isi otomatis (misal tanggal resepsi + 30 hari), sehingga customer tidak perlu picker manual.
5. **Check-in digital hari-H:** QR per tamu (dari `slug_code`), halaman petugas untuk memindai dan menandai `checked_in_at`, plus rekap kehadiran aktual vs RSVP.
6. **Analitik funnel di dashboard:** diundang → dibuka → RSVP → hadir, dan grafik tamu membuka dari waktu ke waktu.
7. **Pengingat massal** (H-7, H-1): template pesan WhatsApp untuk tamu yang belum membuka atau belum RSVP, memanfaatkan data R6.3.
8. **Notifikasi RSVP baru** ke customer lewat email (queue, ringkasan harian agar tidak spam).
9. **Upload QRIS** untuk hadiah, meniru pola `uploadCover` (dan gunakan pipeline R7).
10. **Kustomisasi tema ringan** per undangan (warna aksen, font dari daftar terbatas) sebagai nilai tambah/upsell.
11. **Dua bahasa (ID/EN)** untuk teks template.
12. **Integrasi payment gateway** (pengganti konfirmasi manual R2.2) setelah keputusan penyedia diambil.

---

## Catatan untuk Agent

- Jika sebuah tugas VERIFY ternyata sudah aman, laporkan bukti (test/kode) dan lanjut ke tugas berikutnya. Jangan memaksakan perubahan.
- Setelah tiap phase, ringkas ke user: apa yang diubah, test yang ditambahkan, dan apa yang perlu diputuskan user.
- Kalau sebuah perubahan berisiko merusak data produksi (migration unique, konversi data), buat migration yang aman dan jelaskan langkah backup yang disarankan sebelum menjalankannya.
