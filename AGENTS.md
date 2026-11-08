# AGENTS.md

Wedding Invitation backend (Laravel 13, Inertia.js + React 19, MySQL).

Frontend project (Astro/React) ada di `C:\Project\wed-inv-frontend`.

## How to work on a feature

1. If a spec already exists for the requested feature, read `task-feature/<feature-name>.md` and align your changes to it.
2. For a **new feature**, create `task-feature/<feature-name>.md` (use `task-feature/_TEMPLATE.md`) BEFORE implementing.

For deeper technical context, read `docs/PROJECT_CONTEXT.md`.

## UI conventions

- Table action columns use the reusable `ActionMenu` (`resources/js/components/shared/action-menu.tsx`): one "Action" button that opens an Edit/Delete/etc. dropdown, portal-mounted so it is not clipped by `overflow-x-auto`. Do not add rows of separate action buttons.
- Form fields use the shared UI components with an `error` prop, not raw HTML with hand-copied classes: `Input` (text/email/number/file), `PasswordInput`, and `Combobox` (Select2-style searchable dropdown) from `resources/js/components/ui/`. Pass `options={[{ value, label }]}`; set `searchable={false}` for short lists.
