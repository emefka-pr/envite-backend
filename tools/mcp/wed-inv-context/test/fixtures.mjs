// Fixture pohon kecil untuk test MCP context server.
// Dibuat di folder temp dan dibersihkan setelah setiap test.

import * as fs from 'node:fs';
import * as os from 'node:os';
import * as path from 'node:path';
import { fileURLToPath } from 'node:url';

export function makeFixture() {
  const root = fs.mkdtempSync(path.join(os.tmpdir(), 'wed-inv-mcp-'));
  const write = (rel, content) => {
    const abs = path.join(root, rel);
    fs.mkdirSync(path.dirname(abs), { recursive: true });
    fs.writeFileSync(abs, content);
  };

  write('app/Models/User.php', [
    '<?php',
    'namespace App\\Models;',
    'class User extends Authenticatable',
    '{',
    '    public function invitations() {}',
    '    protected function casts(): array {}',
    '}',
  ].join('\n'));

  write('resources/js/pages/admin/users.tsx', [
    'export function Users() {}',
    'export const config = {};',
    'export class AdminPanel {}',
  ].join('\n'));

  write('docs/NOTE.md', '# Judul\n## Bagian satu\n## Bagian dua');

  write('.env', 'DB_PASSWORD=secret');
  write('vendor/composer/installed.json', '{}');
  write('node_modules/react/index.js', 'module.exports = {};');

  write('app/Http/Controllers/Api/DummyController.php', Array.from({ length: 30 }, (_, i) => `// line ${i + 1}`).join('\n'));

  return { root, cleanup: () => fs.rmSync(root, { recursive: true, force: true }) };
}

// Helper: membuat fixture, menjalankan fn dengan cwd=root, lalu membersihkan.
export async function withFixture(fn) {
  const { root, cleanup } = makeFixture();
  const cwd = process.cwd();
  process.chdir(root);
  try {
    await fn(root);
  } finally {
    process.chdir(cwd);
    cleanup();
  }
}

// Alih path tempfile agar stabil di path Windows.
export const fixturePath = fileURLToPath(import.meta.url);
