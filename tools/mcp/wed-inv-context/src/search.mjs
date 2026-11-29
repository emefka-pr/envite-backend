// Pencarian kode string terbata + pembacaan jendela baris.
//
// - search_code: hasil ≤ max_results, snippet ≤120 karakter, mengabaikan binari/denylist.
// - read_file_window: membaca jendela baris ≤80 baris, dengan metadata total baris.

import * as fs from 'node:fs';
import * as path from 'node:path';
import { BOUNDS, IGNORED_DIRS } from './bounds.mjs';
import { assertInsideRoot, loadGitignore, isIgnored, isIgnoredDir, isSensitiveName, toPosix, virtualRoot } from './walk.mjs';

const TEXT_EXTS = new Set(['.php', '.ts', '.tsx', '.js', '.jsx', '.json', '.yml', '.yaml', '.md', '.css', '.html']);
const SNIPPET = BOUNDS.searchSnippetChars;

function isTextFile(rel) {
  const lower = rel.toLowerCase();
  const ext = lower.includes('.') ? lower.slice(lower.lastIndexOf('.')) : '';
  return TEXT_EXTS.has(ext);
}

function globToRegexp(glob) {
  const g = String(glob).trim();
  if (!g) return null;
  // Pola paling sederhana: `*.php`, `*.{ts,tsx}`, `*.md`, `**/*.php` (perlakukan sebagai sufiks).
  const escaped = g.replace(/[.+^${}()|[\]\\]/g, '\\$&');
  if (escaped.includes('*')) {
    const re = new RegExp('^' + escaped.replace(/\*\*/g, '.*').replace(/\*/g, '[^/]*') + '$');
    return re;
  }
  return new RegExp('^' + escaped + '$');
}

function matchesGlob(rel, glob) {
  const re = globToRegexp(glob);
  if (!re) return true;
  const name = path.posix.basename(rel);
  return re.test(rel) || re.test(name);
}

/**
 * @param {{ query: string, glob?: string, maxResults?: number, subPath?: string }} opts
 */
export function searchCode({ query, glob = '', maxResults = BOUNDS.searchMaxResults, subPath = '' } = {}) {
  if (!query) return { error: 'query wajib diisi.' };
  const root = virtualRoot();
  const cleanSub = subPath ? toPosix(subPath) : '';
  const baseAbs = cleanSub ? assertInsideRoot(cleanSub, root) : (fs.existsSync(root) ? fs.realpathSync(root) : path.resolve(root));
  if (!baseAbs) return { error: 'subPath tidak aman atau tidak ditemukan.' };

  const cap = Math.min(Math.max(Number(maxResults) || BOUNDS.searchMaxResults, 1), BOUNDS.searchMaxResults);
  const patterns = loadGitignore(root);
  const results = [];
  let truncated = false;

  const qLower = String(query).toLowerCase();

  function visit(absDir, relDir) {
    let entries;
    try {
      entries = fs.readdirSync(absDir, { withFileTypes: true });
    } catch {
      return;
    }
    for (const entry of entries) {
      if (results.length >= cap) {
        truncated = true;
        return;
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

      if (isDir) {
        if (IGNORED_DIRS.has(name)) continue;
        visit(absChild, relPosix);
      } else if (isFile) {
        if (!isTextFile(relPosix)) continue;
        if (glob && !matchesGlob(relPosix, glob)) continue;
        let raw;
        try {
          const st = fs.statSync(absChild);
          if (st.size > 512 * 1024) continue;
          raw = fs.readFileSync(absChild, 'utf8');
        } catch {
          continue;
        }
        if (raw.includes('\0')) continue;
        const lines = raw.split(/\r?\n/);
        for (let i = 0; i < lines.length && results.length < cap; i++) {
          const low = lines[i].toLowerCase();
          if (qLower && low.includes(qLower)) {
            const snippet = lines[i].trim().slice(0, SNIPPET);
            results.push({ path: relPosix, line: i + 1, snippet });
          }
        }
        if (results.length >= cap) truncated = true;
      }
    }
  }

  visit(baseAbs, cleanSub);
  return { query: String(query), results, truncated };
}

/**
 * @param {{ path: string, startLine?: number, endLine?: number }} opts
 */
export function readWindow({ path: relPath, startLine = 1, endLine = BOUNDS.windowMaxLines } = {}) {
  const rel = toPosix(relPath);
  if (!rel) return { error: 'path wajib diisi.' };
  const abs = assertInsideRoot(rel);
  if (!abs) return { error: 'path tidak aman atau tidak ditemukan.' };
  const st = fs.statSync(abs);
  if (st.isDirectory()) return { error: 'path adalah direktori, gunakan list_project_tree.' };
  let text;
  try {
    text = fs.readFileSync(abs, 'utf8');
  } catch {
    return { error: 'File tidak dapat dibaca.' };
  }
  const lines = text.split(/\r?\n/);
  const total = lines.length;
  const from = Math.min(Math.max(Number(startLine) || 1, 1), total);
  let to = Math.min(Number(endLine) || BOUNDS.windowMaxLines, from + BOUNDS.windowMaxLines - 1, total);
  if (to < from) to = from;
  const slice = lines.slice(from - 1, to);
  const windowLines = slice.map((l, i) => `${from + i}: ${l}`).join('\n');
  return {
    path: rel,
    total,
    from,
    to,
    truncated: to < total,
    text: windowLines,
  };
}
