# Feature: Custom DateTime Picker untuk Event (akad/resepsi)

Ganti `datetime-local` native browser di card Event `/invitation/edit` dengan picker custom yang bisa di-theming.

## Goal

Customer memilih tanggal + jam akad/resepsi lewat picker custom (kalender + pemilih jam) yang konsisten dengan desain sistem (Tailwind + tema light/dark), bukan tampilan native browser yang berbeda-beda antar browser dan sulit di-style.

## Context & Motivation

- Field `akad_date` / `resepsi_date` saat ini memakai `DateTimeInput` (`resources/js/components/ui/datetime-input.tsx`) — thin wrapper `type="datetime-local"` native. Satu-satunya penyesuaian hanya `appearance-none` + `[color-scheme:light] dark:[color-scheme:dark]` agar ikon kalender kelihatan di dark mode.
- Picker native tidak dapat di-theming (font, warna, layout kalender, format tanggal mengikuti locale browser), dan ikon kalender invisibel di dark mode tanpa hack.
- Stack: React 19 + Inertia + Tailwind 4 + shadcn-style UI components (`Input`, `Button`, `Combobox`, `Card`) + Radix (`@radix-ui/react-slot` sudah ada). Belum ada library kalender/date.

## Requirements

- [x] Tambah dependency: `react-day-picker`, `date-fns` (pairing resmi day-picker), `@radix-ui/react-popover`
- [x] Buat `resources/js/components/ui/calendar.tsx` — wrapper `Calendar` shadcn-style di atas `react-day-picker`, di-style mengikuti token tema yang ada (`--color-*` di `resources/css/app.css`), termasuk dark mode
- [x] Buat `resources/js/components/ui/popover.tsx` — wrapper `Popover` Radix + animation, konsisten dengan `Combobox` (portal/overlay, Escape + outside-click close, z-index di atas card)
- [x] Buat `resources/js/components/ui/datetime-picker.tsx` — komponen `DateTimePicker`:
  - API `value: string` (`YYYY-MM-DDTHH:MM`) + `onChange(value: string)` + `error?` + `disabled?` + `placeholder?` + `id?`, agar drop-in menggantikan `DateTimeInput`
  - Trigger: button outline `h-10` dengan label format Indonesia `d MMM yyyy, HH:mm` + ikon `CalendarIcon` (lucide)
  - Popover berisi: kalender tanggal + dua input jam/menit (atau select jam per 5 menit) + tombol clear
  - Format output tetap `YYYY-MM-DDTHH:MM` agar tidak mengubah kontrak ke backend (`PUT /invitation`) dan Inertia form
- [x] Ganti pemakaian `DateTimeInput` → `DateTimePicker` di `resources/js/pages/invitation/edit.tsx` untuk `akad_date` dan `resepsi_date`
- [x] `npm run build` dan `npm run typecheck` lulus; tidak ada perubahan backend / migrasi / validasi

## API / Endpoints (if any)

Tidak ada perubahan endpoint. Kontrak nilai tetap `akad_date: YYYY-MM-DDTHH:MM` → `PUT /invitation`.

## Data Model Changes (if any)

Tidak ada.

## Admin Panel Changes (if any)

Tidak ada.

## Definition of Done (acceptance criteria)

- [ ] Field Akad Date dan Resepsi Date di `/invitation/edit` menampilkan picker custom (kalender + jam), bukan `datetime-local` native
- [ ] Nilai yang dikirim ke backend tetap berformat `YYYY-MM-DDTHH:MM` dan validasi `akad_date`/`resepsi_date` tetap lolos
- [ ] Picker terlihat benar di light dan dark mode (kalender, trigger, error state `border-destructive`)
- [ ] Keyboard: Escape menutup popover; fokus kembali ke trigger
- [ ] `npm run build` dan `npm run typecheck` lulus

## Files / Areas Affected

- `package.json` / `package-lock.json` (tambah `react-day-picker`, `date-fns`, `@radix-ui/react-popover`)
- `resources/js/components/ui/calendar.tsx` (baru)
- `resources/js/components/ui/popover.tsx` (baru)
- `resources/js/components/ui/datetime-picker.tsx` (baru)
- `resources/js/pages/invitation/edit.tsx` (ganti import & 2 pemakaian)
- `resources/js/components/ui/datetime-input.tsx` (dipertahankan, tidak lagi dipakai edit page)

## Open Questions

- Format label trigger: `d MMM yyyy, HH:mm` (Indonesia) vs `yyyy-MM-dd HH:mm` — dipilih format Indonesia
- Step jam: kelipatan 5 menit via input terpisah (jam + menit) — dipilih agar tidak membatasi pilihan customer
