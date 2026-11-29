// Outline ringan tanpa AST: hanya simbol + nomor baris, tanpa isi file.
//
// Memproses PHP (class/interface/trait/enum/function), TS/TSX (export function/const/class),
// dan Markdown (heading). Bahasa lain: kembalikan pesan yang jelas.

import * as fs from 'node:fs';
import { BOUNDS } from './bounds.mjs';
import { assertInsideRoot, toPosix } from './walk.mjs';

const isPhp = (p) => p.endsWith('.php');
const isTs = (p) => p.endsWith('.ts') || p.endsWith('.tsx');
const isMd = (p) => p.endsWith('.md') || p.endsWith('.markdown');

function clampSymbols(n) {
  const v = Number(n);
  return Number.isFinite(v) && v > 0 ? Math.min(v, BOUNDS.outlineMaxSymbols) : BOUNDS.outlineMaxSymbols;
}

/**
 * @param {string} relPath path relatif POSIX dari root (mis. `app/Models/User.php`)
 * @param {{ maxSymbols?: number }} [opts]
 * @returns {{ path: string, symbols: Array<{kind:string,name:string,line:number}>, truncated: boolean } | { error: string }}
 */
export function getOutline(relPath, { maxSymbols = BOUNDS.outlineMaxSymbols } = {}) {
  const rel = toPosix(relPath);
  if (!rel) return { error: 'path wajib diisi.' };

  const abs = assertInsideRoot(rel);
  if (!abs) return { error: 'path tidak aman atau tidak ditemukan.' };

  const lower = rel.toLowerCase();
  const kind = isPhp(lower) ? 'php' : isTs(lower) ? 'ts' : isMd(lower) ? 'md' : null;
  if (!kind) {
    return {
      error: `Outline tidak didukung untuk ${rel}; gunakan read_file_window untuk jendela baris atau search_code untuk pencarian string.`,
    };
  }

  let text;
  try {
    const st = fs.statSync(abs);
    if (st.size > 512 * 1024) {
      return {
        error: `File terlalu besar (${st.size} byte). Gunakan read_file_window untuk jendela baris sempit atau search_code untuk pencarian string.`,
      };
    }
    text = fs.readFileSync(abs, 'utf8');
  } catch {
    return { error: 'File tidak dapat dibaca.' };
  }

  const cap = clampSymbols(maxSymbols);
  const symbols = [];
  const lines = text.split(/\r?\n/);

  const push = (k, name, line) => {
    if (symbols.length >= cap) return false;
    if (name) symbols.push({ kind: k, name: name.trim(), line });
    return true;
  };

  if (kind === 'php') {
    const patterns = [
      ['class', /^\s*(?:abstract\s+|final\s+)?class\s+([A-Za-z_][A-Za-z0-9_]*)/],
      ['interface', /^\s*interface\s+([A-Za-z_][A-Za-z0-9_]*)/],
      ['trait', /^\s*trait\s+([A-Za-z_][A-Za-z0-9_]*)/],
      ['enum', /^\s*enum\s+([A-Za-z_][A-Za-z0-9_]*)/],
      ['function', /^\s*(?:public|protected|private)?\s*(?:static\s+)?function\s+([A-Za-z_][A-Za-z0-9_]*)\s*\(/],
      ['const', /^\s*(?:public|protected|private)?\s*const\s+([A-Z_][A-Z0-9_]*)/],
    ];
    for (let i = 0; i < lines.length && symbols.length < cap; i++) {
      const line = lines[i];
      const stripped = line.replace(/\/\/.*$/, '').replace(/#.*$/, '');
      for (const [k, re] of patterns) {
        const m = stripped.match(re);
        if (m) {
          push(k, m[1], i + 1);
          break;
        }
      }
    }
  } else if (kind === 'ts') {
    const patterns = [
      ['class', /^\s*export\s+(?:default\s+)?(?:abstract\s+)?class\s+([A-Za-z_][A-Za-z0-9_]*)/],
      ['function', /^\s*export\s+(?:default\s+)?(?:async\s+)?function\s+([A-Za-z_][A-Za-z0-9_]*)\s*\(/],
      ['const', /^\s*export\s+(?:const|let|var)\s+([A-Za-z_][A-Za-z0-9_]*)\b/],
      ['type', /^\s*export\s+(?:type|interface)\s+([A-Za-z_][A-Za-z0-9_]*)/],
      ['arrow', /^\s*(?:export\s+)?const\s+([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(?:async\s*)?\(/],
    ];
    for (let i = 0; i < lines.length && symbols.length < cap; i++) {
      const line = lines[i];
      const stripped = line.replace(/\/\/.*$/, '');
      for (const [k, re] of patterns) {
        const m = stripped.match(re);
        if (m) {
          push(k, m[1], i + 1);
          break;
        }
      }
    }
  } else if (kind === 'md') {
    for (let i = 0; i < lines.length && symbols.length < cap; i++) {
      const m = lines[i].match(/^(#{1,6})\s+(.+)$/);
      if (m) push(`h${m[1].length}`, m[2].replace(/\s+#+\s*$/, ''), i + 1);
    }
  }

  return { path: rel, symbols, truncated: symbols.length >= cap };
}
