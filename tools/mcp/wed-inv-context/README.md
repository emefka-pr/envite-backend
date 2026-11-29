# MCP Context Server — `wed-inv`

MCP server **read-only, stdio, Node.js** yang memberi ringkasan struktur repo tanpa memuat isi file utuh ke konteks.

## Cara pakai

```bash
cd tools/mcp/wed-inv-context
npm install
npm test
npm start
```

Daftarkan di konfigurasi MCP DSH (global profil pengguna):

```yaml
- id: mcp-wed-inv-context
  name: '@deepseek-ai/dsh-mcp-client'
  config:
    serverName: wed-inv-context
    transport: stdio
    command: node
    args: [C:/Project/wed-inv/tools/mcp/wed-inv-context/src/server.mjs]
    cwd: C:/Project/wed-inv
```

## Urutan eksplorasi yang hemat token

1. `list_project_tree` — peta struktur (depth 1–3, maks 200 entri)
2. `get_file_outline` — simbol + nomor baris (maks 80 simbol)
3. `search_code` — snippet ≤120 karakter (maks 30 hasil)
4. `read_file_window` — jendela ≤80 baris untuk edit

Tanpa langkah ini, AI cenderung membaca file utuh lewat tool native.

## Batas keras

- Semua output terpotong; tidak ada isi file utuh.
- Mengabaikan `vendor/`, `node_modules/`, `.git/`, `storage/`, `dist/`, `build/`, `.next/`, `.astro/`, `public/`, `coverage/`, file `.env*`/`*.key`, dan pola `.gitignore`.
- Menolak path yang traversal (`../`) atau symlink yang keluar dari root workspace.
- Read-only: tidak ada mutasi, kredensial, atau jaringan.

## Debugging

- Tool tidak muncul: restart DSH, periksa log `dsh-mcp-client` untuk `wed-inv-context`.
- `npm test` menguji fixture kecil: batas output, denylist, dan keamanan path.
