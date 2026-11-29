# AGENTS.md

Wedding Invitation backend (Laravel 13, Inertia.js + React 19, MySQL).

Frontend project (Astro/React) ada di `C:\Project\wed-inv-frontend`.

## How to work on a feature

1. If a spec already exists for the requested feature, read `task-feature/<feature-name>.md` and align your changes to it.
2. For a **new feature**, create `task-feature/<feature-name>.md` (use `task-feature/_TEMPLATE.md`) BEFORE implementing.

## Token-efficient exploration (MCP context)

Buat eksplorasi repo `wed-inv` yang hemat token memakai MCP `wed-inv-context` terlebih dahulu, sebelum `glob`/`grep`/`read` native:

1. `list_project_tree` (depth 1–3, maks 200 entri) — peta struktur tanpa konten.
2. `get_file_outline` (maks 80 simbol) — class/function/export + nomor baris untuk PHP/TS/TSX, heading untuk Markdown.
3. `search_code` (maks 30 hasil, snippet ≤120 karakter) — potongan pencarian tanpa isi file.
4. `read_file_window` (≤80 baris) — jendela baris sempit untuk edit.

Aturan:

- Jangan baca file penuh bila peta + outline + search sudah cukup.
- Jangan baca `docs/PROJECT_CONTEXT.md` utuh tiap sesi; baca hanya seksi yang relevan dengan tugas berjalan.
- Jangan gunakan glob/grep native untuk eksplorasi awal bila tool MCP sudah tersedia.
- Dokumentasi server & cara debugging: `tools/mcp/wed-inv-context/README.md`.

## Deeper technical context

Baca `docs/PROJECT_CONTEXT.md` hanya bila konteks teknis mendalam diperlukan untuk tugas berjalan, dan hanya seksi yang relevan — jangan baca utuh kecuali tugasnya benar-benar menuntutnya.

## UI conventions

- Table action columns use the reusable `ActionMenu` (`resources/js/components/shared/action-menu.tsx`): one "Action" button that opens an Edit/Delete/etc. dropdown, portal-mounted so it is not clipped by `overflow-x-auto`. Do not add rows of separate action buttons.
- Form fields use the shared UI components with an `error` prop, not raw HTML with hand-copied classes: `Input` (text/email/number/file), `PasswordInput`, and `Combobox` (Select2-style searchable dropdown) from `resources/js/components/ui/`. Pass `options={[{ value, label }]}`; set `searchable={false}` for short lists.
