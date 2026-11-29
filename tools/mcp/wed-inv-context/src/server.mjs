// MCP server stdio: wed-inv-context.
//
// Registri 4 tool read-only yang terikat:
//   list_project_tree   - pohon direktori tanpa konten (depth 1..3, max 200 entri)
//   get_file_outline    - simbol PHP/TS/TSX + nomor baris (maks 80 simbol)
//   search_code         - hasil ≤30, snippet ≤120 karakter
//   read_file_window    - jendela baris ≤80 baris, dengan metadata
//
// Governance: hanya membaca workspace root (cwd server), mengabaikan vendor/.env,
// menolak traversal/symlink keluar root. Tidak ada mutasi, tidak ada jaringan.
//
// Protokol MCP di atas JSON-RPC stdio. Sesi ini adalah expose discovery-on-demand
// (tidak memuat isi file utuh ke konteks).

import { McpServer } from '@modelcontextprotocol/sdk/server/mcp.js';
import { StdioServerTransport } from '@modelcontextprotocol/sdk/server/stdio.js';
import { z } from 'zod';
import { listTree, renderTree } from './walk.mjs';

// Root workspace dari konfigurasi MCP DSH: `--root C:/Project/wed-inv` atau env WED_INV_ROOT.
// Server tidak boleh mengandalkan cwd proses (probe stdio bisa berjalan di direktori lain).
{
  const argv = process.argv.slice(2);
  const idx = argv.indexOf('--root');
  if (idx !== -1 && argv[idx + 1]) process.env.WED_INV_ROOT = argv[idx + 1];
}
import { getOutline } from './outline.mjs';
import { searchCode, readWindow } from './search.mjs';

const server = new McpServer({ name: 'wed-inv-context', version: '1.0.0' });

server.tool('list_project_tree', 'Struktur folder repo tanpa konten. Gunakan duluan sebelum glob native.', { depth: z.number().int().min(1).max(3).default(2).optional() }, async ({ depth }) => {
  const res = listTree({ depth });
  if (res.error) return { content: [{ type: 'text', text: res.error }] };
  const lines = renderTree(res.tree);
  const text = lines.join('\n') + `\n${res.totalEntries} entri${res.truncated ? ' (terpotong di 200)' : ''}`;
  return { content: [{ type: 'text', text }] };
});

server.tool('get_file_outline', 'Simbol (class/function/export) + nomor baris untuk file PHP/TS/TSX/MD. Tanpa isi.', { path: z.string().min(1) }, async ({ path }) => {
  const res = getOutline(path);
  if (res.error) return { content: [{ type: 'text', text: res.error }] };
  const lines = res.symbols.map((s) => `${s.kind} ${s.name} @${s.line}`);
  const text = lines.length ? `${res.path}\n${lines.join('\n')}${res.truncated ? '\n(terpotong di 80 simbol)' : ''}` : `${res.path}\n(tidak ada simbol terdeteksi)`;
  return { content: [{ type: 'text', text }] };
});

server.tool('search_code', 'Cari string di repo dengan snippet pendek (≤120 karakter) dan hasil terbatas (≤30). Gunakan sebelum grep native.', { query: z.string().min(1) }, async ({ query }) => {
  const res = searchCode({ query });
  if (res.error) return { content: [{ type: 'text', text: res.error }] };
  const lines = res.results.map((r) => `${r.path}:${r.line} — ${r.snippet}`);
  const text = lines.length ? lines.join('\n') + (res.truncated ? '\n(terpotong di 30 hasil)' : '') : `Tidak ada hasil untuk "${query}".`;
  return { content: [{ type: 'text', text }] };
});

server.tool(
  'read_file_window',
  'Baca jendela baris sempit (≤80 baris) dengan nomor baris. Gunakan sebelum read native untuk edit.',
  { path: z.string().min(1), start_line: z.number().int().min(1).default(1).optional() },
  async ({ path, start_line }) => {
    const res = readWindow({ path, startLine: start_line });
    if (res.error) return { content: [{ type: 'text', text: res.error }] };
    const tail = res.truncated ? `\n… (total ${res.total} baris, tampil ${res.from}–${res.to})` : `\n(total ${res.total} baris)`;
    return { content: [{ type: 'text', text: res.text + tail }] };
  },
);

const transport = new StdioServerTransport();
await server.connect(transport);
