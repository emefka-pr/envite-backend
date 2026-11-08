# Wedding Invitation Platform — Backend

Backend for a mini SaaS wedding invitation platform. It serves a REST API to the
public Astro invitation frontend and renders the customer and admin dashboards
with Inertia.js + React (there is no separate admin framework such as Filament).

## Roles

- **Public (no login):** open an invitation via its guest link, submit an RSVP,
  read the guestbook.
- **Customer (session):** register/login, manage one invitation, upload media,
  manage guests, monitor RSVPs.
- **Admin (session):** manage all accounts, templates, invitations, orders.

## Tech Stack

| Layer | Technology |
|-------|------------|
| Language | PHP 8.3 |
| Framework | Laravel 13 |
| UI | Inertia.js 3 + React 19 + TypeScript + Tailwind CSS 4 + Vite 8 |
| Auth (web) | Laravel session guard |
| Auth (API) | None — the only API is the public guest endpoint |
| Database | MySQL |

## Project Structure

```
app/
  Http/Controllers/Api/      # InvitationPublicController (guest API)
  Http/Controllers/Customer/ # Dashboard, Invitation, Guest, Rsvp
  Http/Controllers/Admin/    # Dashboard, Invitation, Template, User, Order
  Http/Resources/            # InvitationResource (public-safe fields)
  Models/                    # User, Template, Invitation, Guest, Rsvp, Order
  Policies/                  # InvitationPolicy
  Repositories/ Services/    # business logic (Route → Controller → Service → Repository)
resources/js/pages/          # Inertia pages (auth, dashboard, invitation, admin, settings)
routes/api.php               # public guest API only
routes/web.php               # customer pages
routes/admin.php             # admin pages
database/
  migrations/                # schema for all tables
  seeders/DatabaseSeeder.php # dev users, templates, sample invitation
tests/Feature/               # feature tests for every flow
```

## Getting Started

```bash
composer install
cp .env.example .env
php artisan key:generate
# edit .env: DB_CONNECTION=mysql, DB_DATABASE=wedding_invitation_v1, DB_USERNAME, DB_PASSWORD
mysql -u root -e "CREATE DATABASE wedding_invitation_v1 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate --seed
php artisan storage:link
npm install
npm run dev            # Vite + php artisan serve together
# or run them separately:
php artisan serve      # http://localhost:8000
npm run dev:vite
```

### Dev credentials (seeder — never production)

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@example.com` | `password` |
| Customer | `customer@example.com` | `password` |

Admin signs in to `/admin`, customers to `/dashboard`.

### Commands

| Command | Purpose |
|---------|---------|
| `php artisan test` | Run the feature suite |
| `./vendor/bin/pint --dirty` | Format changed PHP files |
| `npm run build` | Build the Inertia assets |
| `npm run lint` | ESLint over `resources/js` |
| `php artisan route:list --except-vendor` | List routes |

## Documentation

- `docs/OVERVIEW.md` — full architecture, endpoints, business rules and flows.
- `docs/PROJECT_CONTEXT.md` — deeper technical context and conventions.
- `AGENTS.md` — working rules for coding agents.
