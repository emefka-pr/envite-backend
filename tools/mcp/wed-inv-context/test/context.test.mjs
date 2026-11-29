// Test batas output, denylist, dan keamanan path untuk MCP context server.

import { describe, it } from 'node:test';
import assert from 'node:assert/strict';

import { listTree, assertInsideRoot } from '../src/walk.mjs';
import { getOutline } from '../src/outline.mjs';
import { searchCode, readWindow } from '../src/search.mjs';
import { withFixture } from './fixtures.mjs';

describe('list_project_tree', () => {
  it('memberi pohon tanpa vendor/node_modules/.env', async () => {
    await withFixture(async () => {
      const res = listTree({ depth: 3 });
      const text = JSON.stringify(res.tree);
      assert.ok(text.includes('app/Models/User.php'));
      assert.ok(!text.includes('vendor'));
      assert.ok(!text.includes('node_modules'));
      assert.ok(!text.includes('.env'));
      assert.ok(res.totalEntries < 200);
    });
  });
});

describe('get_file_outline', () => {
  it('mendeteksi class + function PHP dengan nomor baris', async () => {
    await withFixture(async () => {
      const res = getOutline('app/Models/User.php');
      assert.equal(res.path, 'app/Models/User.php');
      const kinds = res.symbols.map((s) => s.kind);
      assert.ok(kinds.includes('class'));
      assert.ok(kinds.includes('function'));
      for (const s of res.symbols) {
        assert.ok(s.name && s.line > 0);
      }
    });
  });

  it('mendeteksi function/const TSX', async () => {
    await withFixture(async () => {
      const res = getOutline('resources/js/pages/admin/users.tsx');
      assert.ok(res.symbols.some((s) => s.kind === 'function' && s.name === 'Users'));
      assert.ok(res.symbols.some((s) => s.kind === 'const' && s.name === 'config'));
    });
  });

  it('mendeteksi heading Markdown', async () => {
    await withFixture(async () => {
      const res = getOutline('docs/NOTE.md');
      assert.ok(res.symbols.some((s) => s.kind === 'h1'));
      assert.ok(res.symbols.some((s) => s.kind === 'h2'));
    });
  });

  it('menolak file tidak didukung atau hilang', () => {
    const res = getOutline('unknown.xyz');
    assert.ok(res.error);
    const missing = getOutline('does/not/exist.php');
    assert.ok(missing.error);
  });
});

describe('search_code', () => {
  it('mengembalikan path + baris + snippet ≤120 karakter', async () => {
    await withFixture(async () => {
      const res = searchCode({ query: 'invitations', maxResults: 30 });
      assert.ok(res.results.length > 0);
      for (const r of res.results) {
        assert.ok(r.path && r.line > 0);
        assert.ok(r.snippet.length <= 120);
      }
    });
  });

  it('mengabaikan vendor/node_modules/.env', async () => {
    await withFixture(async () => {
      const res = searchCode({ query: 'DB_PASSWORD' });
      assert.ok(!res.results.some((r) => r.path.includes('.env')));
      const v = searchCode({ query: 'module.exports' });
      assert.ok(!v.results.some((r) => r.path.includes('node_modules')));
    });
  });
});

describe('read_file_window', () => {
  it('hanya mengembalikan ≤80 baris dan menolak traversal', async () => {
    await withFixture(async () => {
      const res = readWindow({ path: 'app/Http/Controllers/Api/DummyController.php', startLine: 1, endLine: 200 });
      const count = res.text.split('\n').length;
      assert.ok(count <= 80);
      const bad = readWindow({ path: '../outside.php' });
      assert.ok(bad.error);
    });
  });
});

describe('assertInsideRoot', () => {
  it('menolak traversal dan symlink keluar root', async () => {
    await withFixture(async () => {
      assert.equal(assertInsideRoot('../secret.php'), null);
      assert.equal(assertInsideRoot('app/../../etc/passwd'), null);
      const ok = assertInsideRoot('app/Models/User.php');
      assert.ok(ok && ok.includes('User.php'));
    });
  });
});
