# Feature: MCP Context Server (hed-inv)

Menyediakan MCP server stdio read-only yang memberi ringkasan struktur file (`tree`, `outline`, `search`) agar eksplorasi repo tidak memuat isi file utuh.

## Goal

AI yang bekerja di repo `wed-inv` dapat menavigasi kode dengan token yang jauh lebih rendah: struktur → simbol → snippet → jendela baris sempit, tanpa membaca file utuh.

## Context & Motivation

Setiap sesi yang menavigasi lewat `read`/`glob`/`grep` native berisiko memuat banyak file penuh ke konteks. MCP ringkasan menyediakan lapisan eksplorasi yang hasilnya pendek, terikat, dan dapat diprediksi.

## Requirements

- [ ] MCP server stdio read-only di `tools/mcp/wed-inv-context/`, Node.js, tanpa jaringan.
- [ ] Tool: `list_project_tree`, `get_file_outline`, `search_code`, `read_file_window` — semua dengan batas output wajib (depth, max_entries, max_results, max_symbols, maks 80 baris).
- [ ] Walker menghormati `.gitignore` + denylist: `vendor/`, `node_modules/`, `.git/`, `.env*`, `*.key`, `storage/`, hasil build, dan symlink yang keluar dari root.
- [ ] Selalu memakai virtual workspace root `C:\Project\wed-inv` (cwd dari konfigurasi MCP DSH; default `process.cwd()`).
- [ ] Output ringkas dan terstruktur, tanpa isi file utuh.
- [ ] Terdaftar di konfigurasi MCP DSH pengguna (global), mengarah ke root `wed-inv`.
- [ ] Instruksi repository di `AGENTS.md` memaksa urutan eksplorasi hemat token.
- [ ] Dokumentasi singkat di `tools/mcp/wed-inv-context/README.md` (cara pakai, batas, debugging).

## API / Endpoints (jika ada)

Alat MCP (bukan HTTP):

| Tool | Input penting | Output | Batas |
|------|--------------|--------|-------|
| `list_project_tree` | `depth` 1–3, `max_entries` (default 200), `path?` | pohon file/folder + hitungan | tanpa konten |
| `get_file_outline` | `path`, `max_symbols` (default 80) | simbol PHP/TS/TSX + nomor baris; heading Markdown | hanya simbol |
| `search_code` | `query`, `glob`, `max_results` (default 30) | path + nomor baris + snippet ≤120 karakter | ≤30 hasil |
| `read_file_window` | `path`, `start_line`, `end_line` | teks jendela sempit + metadata | ≤80 baris |

## Data Model Changes (jika ada)

Tidak ada.

## Admin Panel Changes (jika ada)

Tidak ada.

## Definition of Done (acceptance criteria)

- [ ] `tools/mcp/wed-inv-context/README.md` dengan cara pakai dan daftar tool.
- [ ] Unit test dengan fixture kecil yang membuktikan batas output & keamanan path (`npm test`).
- [ ] Server terdaftar di DSH sebagai MCP global `wed-inv-context`.
- [ ] `AGENTS.md` diperbarui dengan aturan eksplorasi hemat token (urutan tree → outline → search → window).
- [ ] Baseline token eksplorasi diukur sebelum & sesudah MCP (catatan token DSH).
- [ ] `php artisan test` tetap hijau (harness di luar runtime aplikasi).

## Files / Areas Affected

- `tools/mcp/wed-inv-context/` (baru)
- `AGENTS.md` (tambah aturan eksplorasi)
- Konfigurasi MCP DSH pengguna (global, di luar repo)

## Open Questions

- Apakah server global multi-project (root sebagai parameter) diperlukan setelah MVP terbukti hemat? Tunggu hasil pengukuran baseline.
- Apakah outline perlu diperluas ke JS/AST tree-sitter bila regex ringan terbukti kurang akurat? Evaluasi setelah pemakaian nyata.
