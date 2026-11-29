// Batas global MVP: semua output tool dibatasi agar tidak pernah mengembalikan isi file utuh.
export const BOUNDS = Object.freeze({
  treeDepthMin: 1,
  treeDepthMax: 3,
  treeDepthDefault: 2,
  treeMaxEntries: 200,
  outlineMaxSymbols: 80,
  searchMaxResults: 30,
  searchSnippetChars: 120,
  windowMaxLines: 80,
});

export const IGNORED_DIRS = new Set([
  'vendor',
  'node_modules',
  '.git',
  'storage',
  'dist',
  'build',
  '.next',
  '.astro',
  'public',
  'coverage',
]);
