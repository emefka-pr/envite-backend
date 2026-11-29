// Walker + keamanan path untuk MCP context server.
//
// - Root workspace utama adalah process.cwd() (diatur lewat `cwd` pada konfigurasi MCP DSH).
// - Menghormati .gitignore sederhana + denylist IGNORED_DIRS dan file sensitif (.env*, *.key).
// - Menolak setiap path yang lolos dari root (traversal, prefix sibling, prefix root palsu)
//   dan setiap symlink yang izinnya keluar dari root.
//
// Node >= 18, tanpa dependensi eksternal.

import * as fs from 'node:fs';
import * as path from 'node:path';
import { BOUNDS, IGNORED_DIRS } from './bounds.mjs';

const isAbsolutePosix = (p) => /^\/[^/]/.test(p);
const isAbsoluteWin = (p) => /^[a-zA-Z]:[\\/]/.test(p);

/**
 * Root virtual MCP: workspace root dari konfigurasi MCP DSH (arg --root / env WED_INV_ROOT),
 * bukan cwd proses server. Default jatuh ke process.cwd() hanya untuk test lokal.
 * Normalisasi ke bentuk `C:/Project/wed-inv` untuk perbandingan.
 */
export function virtualRoot(cwd = process.env.WED_INV_ROOT || process.cwd()) {
  return cwd.replace(/\\/g, '/').replace(/\/+$/, '');
}

/** Normalisasi path input user ke bentuk POSIX relatif tanpa prefix `./`. */
export function toPosix(p) {
  return String(p)
    .replace(/\\/g, '/')
    .replace(/^\.\//, '')
    .replace(/\/{2,}/g, '/')
    .replace(/^\//, '');
}

export function isSensitiveName(name) {
  const n = name.toLowerCase();
  return n === '.env' || n.startsWith('.env.') || n.endsWith('.key') || n.endsWith('.pem') || n === 'id_rsa' || n === 'id_ed25519';
}

export function isIgnoredDir(name) {
  return IGNORED_DIRS.has(name);
}

/** Membaca .gitignore sederhana: baris kosong, komentar (#), dan pola folder diakhiri `/`. */
export function loadGitignore(root) {
  const patterns = [];
  const file = path.join(root, '.gitignore');
  if (!fs.existsSync(file)) return patterns;
  try {
    const text = fs.readFileSync(file, 'utf8');
    for (const raw of text.split(/\r?\n/)) {
      const line = raw.trim();
      if (!line || line.startsWith('#') || line.startsWith('!')) continue;
      // Simplifikasi: hanya pola direktori diakhiri `/` dan pola file eksak.
      const dir = line.endsWith('/') ? line.slice(0, -1) : null;
      const name = dir || line;
      patterns.push({ dir: !!dir, name });
    }
  } catch {
    // Gagal baca gitignore: perlakukan sebagai kosong, denylist tetap bekerja.
  }
  return patterns;
}

export function isIgnored(relPosix, patterns) {
  for (const p of patterns) {
    // Pola direktori (mis. `vendor/`): abaikan semua yang di bawahnya.
    if (p.dir && (relPosix === p.name || relPosix.startsWith(p.name + '/'))) return true;
    // Pola file eksak (mis. `composer.lock` atau `*.log` sederhana tidak didukung penuh).
    if (!p.dir && (relPosix === p.name || relPosix.endsWith('/' + p.name))) return true;
  }
  return false;
}

/**
 * Verifikasi sebuah path (relatif POSIX dari root) benar-benar di dalam root.
 * Mengembalikan absolute path valid atau null bila tidak aman / tidak ada.
 * - Menolak absolute path, traversal `..`, dan symlink yang keluar dari root.
 */
export function assertInsideRoot(relPosix, root = virtualRoot()) {
  const rel = toPosix(relPosix);
  if (isAbsolutePosix(rel) || isAbsoluteWin(rel)) return null;
  if (rel.includes('..')) return null;
  if (rel === '') return null;

  const abs = path.resolve(root, rel);
  const rootReal = fs.existsSync(root) ? fs.realpathSync(root) : path.resolve(root);
  const relToRoot = path.relative(rootReal, abs);
  if (relToRoot.startsWith('..') || path.isAbsolute(relToRoot)) return null;

  if (!fs.existsSync(abs)) return null;
  let real;
  try {
    real = fs.realpathSync(abs);
  } catch {
    return null;
  }
  const realRel = path.relative(rootReal, real);
  if (realRel.startsWith('..') || path.isAbsolute(realRel)) return null;
  return real;
}

/**
 * Membangun pohon direktori terbatas: hanya nama + kedalaman, tanpa konten.
 * Struktur: `{ path, name, type: 'dir'|'file', children? }`.
 * Batas: depth 1..3 dan max_entries (default 200). Mengabaikan denylist & .gitignore.
 */
export function listTree({ depth = BOUNDS.treeDepthDefault, maxEntries = BOUNDS.treeMaxEntries, subPath = '' } = {}) {
  const root = virtualRoot();
  const cleanSub = subPath ? toPosix(subPath) : '';

  const baseAbs = cleanSub ? assertInsideRoot(cleanSub, root) : (fs.existsSync(root) ? fs.realpathSync(root) : path.resolve(root));
  if (!baseAbs) {
    return { error: 'subPath tidak aman atau tidak ditemukan.' };
  }
  if (!fs.statSync(baseAbs).isDirectory()) {
    return { error: 'subPath bukan direktori.' };
  }

  const treeDepth = Math.min(Math.max(Number(depth) || BOUNDS.treeDepthDefault, BOUNDS.treeDepthMin), BOUNDS.treeDepthMax);
  const cap = Math.min(Math.max(Number(maxEntries) || BOUNDS.treeMaxEntries, 1), BOUNDS.treeMaxEntries);
  const patterns = loadGitignore(root);
  let count = 0;
  let truncated = false;

  function walk(absDir, relDir, d) {
    const node = { name: relDir === '' ? path.basename(absDir) : path.basename(relDir), path: relDir === '' ? '.' : relDir, type: 'dir', children: [] };
    let entries;
    try {
      entries = fs.readdirSync(absDir, { withFileTypes: true });
    } catch {
      return node;
    }
    // Urut: direktori dulu, lalu file; abjad.
    entries.sort((a, b) => {
      if (a.isDirectory() !== b.isDirectory()) return a.isDirectory() ? -1 : 1;
      return a.name.localeCompare(b.name);
    });

    for (const entry of entries) {
      if (count >= cap) {
        truncated = true;
        break;
      }
      const name = entry.name;
      if (isIgnoredDir(name)) continue;
      if (isSensitiveName(name)) continue;

      const relPosix = relDir === '' ? name : `${relDir}/${name}`;
      if (isIgnored(relPosix, patterns)) continue;

      const absChild = path.join(absDir, name);
      let isDir = entry.isDirectory();
      let isFile = entry.isFile();
      if (entry.isSymbolicLink()) {
        // Tentukan target absolut; tolak bila keluar dari root.
        let targetAbs;
        try {
          targetAbs = fs.realpathSync(absChild);
        } catch {
          continue;
        }
        const rootReal = fs.realpathSync(root);
        const r = path.relative(rootReal, targetAbs);
        if (r.startsWith('..') || path.isAbsolute(r)) continue;
        const st = fs.statSync(targetAbs);
        isDir = st.isDirectory();
        isFile = st.isFile();
      }
      if (!isDir && !isFile) continue;

      count += 1;
      if (isDir) {
        if (d + 1 >= treeDepth) {
          node.children.push({ name, path: relPosix, type: 'dir', children: [] });
        } else {
          node.children.push(walk(absChild, relPosix, d + 1));
        }
      } else {
        node.children.push({ name, path: relPosix, type: 'file' });
      }
    }
    return node;
  }

  const tree = walk(baseAbs, cleanSub, 0);
  return { root: path.basename(root), tree, truncated, totalEntries: count };
}

/** Merender pohon sebagai teks ringkas (tanpa konten). */
export function renderTree(node, prefix = '', isLast = true, depth = 0) {
  const lines = [];
  const connector = depth === 0 ? '' : isLast ? '└─ ' : '├─ ';
  lines.push(prefix + connector + node.name + (node.type === 'dir' ? '/' : ''));
  if (node.children && node.children.length) {
    const childPrefix = prefix + (depth === 0 ? '' : isLast ? '   ' : '│  ');
    node.children.forEach((child, i) => {
      lines.push(...renderTree(child, childPrefix, i === node.children.length - 1, depth + 1));
    });
  }
  return lines;
}
