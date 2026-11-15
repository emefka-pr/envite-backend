# Feature: Template Tiers

Template dikelompokkan ke dalam tier berbayar (Gratis / Signature / Exclusive) yang bisa dikelola admin, menggantikan flag `is_premium` + `price` per template.

## Goal

Admin bisa mengatur paket harga template tanpa mengubah kode: menambah tier baru, mengubah harga, dan memindahkan template antar tier. Customer melihat katalog yang dikelompokkan per tier dengan harga yang jelas, dan membayar sekali per tier.

## Context & Motivation

Sebelumnya premium hanya boolean per template (`templates.is_premium`) dengan harga menempel di template (`templates.price`). Konsekuensinya:

- Tidak ada konsep tingkatan; semua template berbayar terasa setara.
- Menambah paket harga baru = ubah kode/enum + deploy.
- Customer yang sudah membayar template A harus membayar lagi untuk template B, meski sederajat.

Tier menjadikan harga sebagai data dan memberi aturan akses yang adil: **satu pembayaran membuka tier itu dan semua tier di bawahnya**.

## Requirements

- [ ] Tabel `template_tiers` (name, slug, level, price, description, is_active) dengan `level` unik.
- [ ] `templates.tier_id` wajib, default ke tier Gratis saat insert; kolom `is_premium` dan `price` dihapus.
- [ ] `orders.tier_name` + `orders.tier_level` sebagai snapshot riwayat.
- [ ] Harga per tier: Gratis Rp 0, Signature Rp 150.000, Exclusive Rp 250.000.
- [ ] Gating: order `paid` level N membuka template level ≤ N.
- [ ] Naik tier membuat satu order `pending` (tidak duplikat); turun tier / tier yang sudah lunas tidak membuat order.
- [ ] Pindah ke template yang belum lunas meng-unpublish undangan yang live.
- [ ] Galeri customer dikelompokkan per tier (judul grup + harga).
- [ ] Admin: CRUD tier di `/admin/tiers` + menu sidebar "Tiers".
- [ ] Admin: form template memakai pilihan tier, bukan toggle premium + harga.
- [ ] Mengubah harga tier menyinkronkan `amount` order `pending`; order `paid` tidak berubah.
- [ ] Tier nonaktif menyembunyikan template-nya dari galeri dan menolak pemilihan.
- [ ] Tier yang masih dipakai template tidak bisa dihapus.

## API / Endpoints (if any)

Tidak ada perubahan REST API publik. Perubahan payload Inertia:

| Page | Perubahan |
|------|-----------|
| `invitation/create`, `invitation/edit` | `templates[]` membawa `tier {id,name,slug,level,price}`; `invitation.template.tier` |
| `admin/templates` | kolom tier menggantikan premium/price |
| `admin/tiers` | halaman baru (index/create/edit) |
| `admin/orders` | kolom tier dari snapshot order |

## Data Model Changes (if any)

- New table: `template_tiers`
- Changed: `templates` (+`tier_id`, -`is_premium`, -`price`)
- Changed: `orders` (+`tier_name`, +`tier_level`)
- New model: `App\Models\TemplateTier`
- Migration: `create_template_tiers_table`

## Admin Panel Changes (if any)

- Route `/admin/tiers` (index, create, store, edit, update, destroy).
- Menu sidebar admin "Tiers" setelah Templates.
- Form template: `tier_id` wajib.

## Definition of Done (acceptance criteria)

- [ ] `php artisan migrate` bersih di MySQL dev dan SQLite test.
- [ ] Semua test lama hijau; test gating ditulis ulang ke level tier.
- [ ] Test baru: CRUD tier, validasi slug/level unik, larangan hapus tier terpakai, gating per level, sinkronisasi harga order pending.
- [ ] `vendor/bin/pint --dirty` bersih, `npm run typecheck`, `npm run lint`, `npm run build` bersih.
- [ ] Dokumentasi diperbarui.

## Files / Areas Affected

- `database/migrations/`, `database/seeders/`
- `app/Models/`, `app/Repositories/`, `app/Services/`, `app/Http/Controllers/Admin/`, `app/Http/Requests/Admin/`
- `routes/admin.php`
- `resources/js/types/`, `resources/js/lib/navigation.ts`, `resources/js/features/templates/`, `resources/js/pages/admin/`, `resources/js/pages/invitation/`
- `tests/Feature/`
- `docs/`

## Open Questions

- Price override per template: tidak dipakai. Harga sepenuhnya milik tier.
