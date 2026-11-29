# Feature: Invitation Media Upload UI (cover & gallery)

Upload animasi + preview untuk cover image dan gallery pada `/invitation/edit`.

## Goal

Halaman `/invitation/edit` saat ini memakai `<input type="file">` polos: customer tidak
melihat gambar yang dipilih sebelum menekan Upload, tidak tahu progres upload, dan tidak
mendapat feedback selain reload halaman. Feature ini menggantinya dengan dropzone yang
punya preview instan, animasi upload (progress bar + status), dan animasi sukses.

## Context & Motivation

- Cover: satu file (max 5MB) → `POST /invitation/cover`, server menimpa cover lama.
- Gallery: banyak file (max 12 total, 5MB per file) → `POST /invitation/gallery`,
  file ditambahkan (append), bukan menimpa.
- Keduanya redirect `back()` dengan flash `success`, sehingga Inertia me-render ulang
  props halaman. Komponen tidak unmount, jadi state lokal (preview/progress) harus
  dibersihkan manual di `onSuccess`.
- Inertia `useForm().progress` sudah terisi otomatis untuk request `forceFormData`,
  jadi progress bar bisa dibuat tanpa library tambahan.

## Requirements

- [x] Dropzone reusable (drag & drop + klik + keyboard `Enter`/`Space`) di
      `resources/js/components/ui/dropzone.tsx`, dengan state drag-over, error, dan disabled.
- [x] Cover: preview langsung setelah file dipilih (object URL), nama file + ukuran,
      tombol ganti/batal, progress bar animasi saat upload, status sukses yang memudar,
      dan tombol hapus cover yang ada (dengan state loading).
- [x] Gallery: preview thumbnail untuk semua file terpilih, hapus per-file sebelum upload,
      info jumlah/ukuran total, progress bar animasi saat upload, thumbnail baru muncul
      dengan animasi staggered setelah upload sukses, hapus foto lama dengan state loading.
- [x] Validasi client-side (tipe gambar + max 5MB, max 12 foto galeri) dengan pesan error
      yang ramah; error server (`errors.cover`, `errors.gallery`, `errors.gallery.*`)
      tetap ditampilkan.
- [x] Animasi CSS (`fade-in-up`, `pop`, `shake`) di `resources/css/app.css` dan
      menghormati `prefers-reduced-motion` (utility `motion-reduce:animate-none`).
- [x] Tidak ada perubahan backend / route / payload.

## API / Endpoints (if any)

Tidak berubah. Tetap memakai:

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| POST | `/invitation/cover` | session | field `cover`, image max 5MB |
| DELETE | `/invitation/cover` | session | hapus cover |
| POST | `/invitation/gallery` | session | field `gallery[]`, max 12 total |
| DELETE | `/invitation/gallery/{path}` | session | hapus satu foto galeri |

## Data Model Changes (if any)

Tidak ada.

## Admin Panel Changes (if any)

Tidak ada.

## Definition of Done (acceptance criteria)

- [x] Cover: pilih/drop gambar → preview langsung muncul; klik Upload → progress bar
      bergerak dan persentase tampil; sukses → badge "Cover diperbarui" beranimasi.
- [x] Gallery: pilih banyak gambar → grid preview; bisa hapus salah satu sebelum upload;
      upload → progress bar; sukses → foto baru tampil dengan animasi.
- [x] File > 5MB atau bukan gambar ditolak sebelum request dikirim, dengan pesan jelas.
- [x] Galeri penuh (12 foto) menonaktifkan dropzone dengan hint.
- [x] `npm run typecheck`, `npm run lint`, `npm run build` pass; `php artisan test` tetap hijau.

## Files / Areas Affected

- `resources/css/app.css` (keyframes + `--animate-*` theme tokens)
- `resources/js/components/ui/dropzone.tsx` (baru)
- `resources/js/features/invitation/media-limits.ts` (baru — batas & validasi bersama)
- `resources/js/features/invitation/upload-progress.tsx` (baru)
- `resources/js/features/invitation/cover-image-uploader.tsx` (baru)
- `resources/js/features/invitation/gallery-uploader.tsx` (baru)
- `resources/js/pages/invitation/edit.tsx` (pakai komponen baru)

## Open Questions

- Apakah admin template form (`pages/admin/templates/*`) juga mau memakai dropzone yang
  sama? Belum termasuk; bisa jadi follow-up kecil karena komponennya reusable.
  (Resolved untuk scope ini: hanya `/invitation/edit`.)

## Verification

Diverifikasi end-to-end dengan Chrome headless (Playwright) terhadap salinan lokal data
uji (bukan data customer): preview cover, progress overlay 88%, sukses, preview galeri
multi-file, upload batch, state galeri penuh 12/12, penolakan file non-gambar,
drag-over state, drop file, hapus cover, serta layout mobile 390px.

