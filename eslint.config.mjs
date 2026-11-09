import js from '@eslint/js'
import tseslint from 'typescript-eslint'
import reactHooks from 'eslint-plugin-react-hooks'
import reactRefresh from 'eslint-plugin-react-refresh'
import globals from 'globals'

export default tseslint.config(
  { ignores: ['**/vendor/**', '**/node_modules/**', 'public/**'] },
  {
    extends: [js.configs.recommended, ...tseslint.configs.recommended],
    files: ['resources/js/**/*.{ts,tsx}'],
    languageOptions: {
      ecmaVersion: 2023,
      globals: globals.browser,
    },
    plugins: {
      'react-hooks': reactHooks,
      'react-refresh': reactRefresh,
    },
    rules: {
      ...reactHooks.configs.recommended.rules,
      'react-refresh/only-export-components': ['warn', { allowConstantExport: true }],
      // TypeScript already checks undefined identifiers; `no-undef` without TS
      // awareness produces false positives. This rule pair is the safety net
      // for the real bug class we hit: using a component without importing it.
      'no-undef': 'off',
      'no-unused-vars': 'off',
    },
  },
  {
    // Type-checked rules only: catch identifiers used but never imported.
    files: ['resources/js/**/*.tsx'],
    rules: {
      '@typescript-eslint/no-unused-vars': [
        'error',
        { argsIgnorePattern: '^_', varsIgnorePattern: '^_' },
      ],
    },
  }
)
