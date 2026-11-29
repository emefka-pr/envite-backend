# Feature: Customer Template Selection (Gallery)

## Goal

Customer memilih template undangan lewat **galeri kartu** (thumbnail, kategori, badge premium, harga, tombol Preview) — bukan dropdown polos. Customer juga bisa **mengganti template kapan saja** dari halaman edit.

## Scope

- Galeri template reusable di `/invitation/create` dan `/invitation/edit`.
- Preview template membuka `preview_url` di tab baru.
- Ganti template dari `/invitation/edit` (langsung `PUT /invitation`).

## Out of Scope

- Gating premium / checkout / payment gateway. Template premium tetap bisa dipakai gratis; badge + harga hanya informasi.
- Rendering template di frontend Astro (project terpisah).

## Backend Changes

- `TemplateRepository::getActive()` — select `id, name, slug, category, is_premium, price, thumbnail, preview_url`, urut `is_premium` lalu `name`.
- `Customer\InvitationController::edit()` — kirim `template` (aktif) + `templates` (daftar aktif).
- Tidak ada perubahan request/repository untuk update: `UpdateInvitationRequest` sudah menerima `template_id` (`nullable`, `exists` + `status=active`).

## Frontend Changes

- `types/index.ts` — `TemplateOption` (+ `slug`, `category`, `price`, `thumbnail`, `preview_url`); `InvitationData` (+ `template`).
- `features/templates/template-card.tsx` (baru) — kartu + state selected + tombol Preview.
- `features/templates/template-gallery.tsx` (baru) — grid + empty state.
- `pages/invitation/create.tsx` — pakai galeri.
- `pages/invitation/edit.tsx` — Card "Template" + Change Template (galeri inline).

## Tests

- `tests/Feature/Customer/CustomerDashboardTest.php` — edit mengekspos `template`/`templates`, customer bisa ganti template, template inactive ditolak, create mengirim `thumbnail`/`price`.
- `tests/Feature/Customer/CustomerDashboardTest.php` — date round-trip: format `Y-m-d\TH:i`, simpan tanpa pergeseran timezone, input invalid ditolak.
- `tests/Feature/InvitationTest.php` — API publik men-serialisasi datetime sebagai UTC yang setara dengan wall time WIB.

## Definition of Done

- [x] Customer memilih template dari galeri saat create.
- [x] Customer bisa mengganti template dari halaman edit.
- [x] Template `inactive` tidak muncul di galeri dan ditolak saat submit.
- [x] Preview membuka `preview_url`.
- [x] Field Akad/Resepsi memakai `DateTimeInput` dan menampilkan error validasi.
- [x] `php artisan test` hijau, `npm run build` sukses.

## Layout Update (desktop column flow)

Awalnya galeri dirender satu `<section>` per tier, masing-masing dengan grid
3 kolom sendiri. Karena hampir setiap tier hanya berisi 1 template, di desktop
kartu-kartu turun ke bawah dengan 2 sel kosong di kanan tiap baris.

Sekarang: **satu grid** untuk semua template (urutan tetap tier lalu nama),
tier + harga tetap terlihat lewat badge di tiap kartu, dan jumlah kolom mengikuti
**lebar kontainer** (container query), bukan viewport:

`grid-cols-1 @min-[520px]:grid-cols-2 @min-[840px]:grid-cols-3 @min-[1120px]:grid-cols-4`

Container query dipakai karena galeri muncul di dalam card yang lebarnya berbeda
(`/invitation/create` vs `/invitation/edit`). Hasil ukur: 1440px → 3 kolom sejajar,
1024px → 2 kolom, 390px → 1 kolom.

