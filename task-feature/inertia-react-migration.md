# Feature: Inertia + React Migration (Full)

Migrate `wed-inv` to match the tech stack & architecture of `C:\Project\CODE\master-app`:
Laravel 13 + Inertia.js v3 + React 19 + TypeScript 6 + Tailwind CSS v4 + Vite 8, using the
Controller → Service → Repository + Form Request pattern.

## Goal

Replace the current UI (Filament admin + REST-API customer dashboard) with an Inertia + React app.
Keep the public invitation frontend on Astro (REST API). Preserve all existing features.

## Context & Motivation

`wed-inv` is built on Filament 5.7 + REST API. `master-app` uses Inertia + React + TS + Tailwind,
with a layered backend (Controller → Service → Repository, Form Requests). We adopt that stack.

## Phased Plan (incremental)

### Phase A — Foundation & Backend Patterns
- Add `inertiajs/inertia-laravel`; add React + TS + Tailwind + Vite frontend deps.
- Set up `resources/js` (app.tsx, layouts, base UI components, `@/` alias).
- Set up `HandleInertiaRequests` middleware.
- Create `app/Services/`, `app/Repositories/`, `app/Http/Requests/`; register DI bindings.

### Phase B — Auth (Inertia)
- Convert login/register to Inertia pages (session auth). `routes/auth.php`.

### Phase C — Customer Dashboard (Inertia)
- Build customer dashboard (invitation, edit, upload media, view RSVPs).

### Phase D — Admin (Inertia)
- Convert Filament admin resources (templates, invitations, users, orders) to Inertia pages.

### Phase E — Cleanup
- Remove Filament; remove now-redundant customer REST API; keep public REST API for Astro.

## Requirements

- [ ] Same stack & conventions as master-app (layered backend, Inertia React frontend).
- [ ] Admin panel access restricted to `role = admin`; customer dashboard to `role = customer`.
- [ ] Public invitation API stays available for Astro frontend.
- [ ] All existing features preserved.

## Definition of Done (per phase)

- Each phase: tests pass (`php artisan test`), frontend builds (`npm run build`), Pint clean.
- Phase A specifically: `composer run dev` runs server + Vite; a base Inertia page renders.

## Files / Areas Affected

- `composer.json`, `package.json`, `vite.config.js`, `tsconfig.json`
- `resources/js/*`, `resources/css/app.css`
- `app/Http/Middleware/HandleInertiaRequests.php`
- `app/Services/*`, `app/Repositories/*`, `app/Http/Requests/*`
- `bootstrap/app.php`, `routes/web.php`, `routes/auth.php`
- `app/Providers/AppServiceProvider.php`

## Open Questions

- Role-based access middleware approach for admin vs customer dashboard.
- Whether customer keeps REST API endpoints (Astro uses public only; customer dashboard is Inertia).
