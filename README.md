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
  Http/Controllers/Admin/    # Dashboard, Invitation, Template, TemplateTier, User, Order
  Http/Resources/            # InvitationResource (public-safe fields)
  Models/                    # User, Template, TemplateTier, Invitation, Guest, Rsvp, Order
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

## Deployment

### Environment

Set these in production (see `.env.example`):

| Variable | Purpose |
|----------|---------|
| `APP_ENV=production`, `APP_DEBUG=false` | Never ship debug output |
| `APP_KEY` | Generated once with `php artisan key:generate`; required by the preview-token HMAC |
| `APP_URL` | Backend URL |
| `FRONTEND_URL` | Public Astro URL used to build per-guest share links |
| `CORS_ALLOWED_ORIGINS` | Comma-separated list of allowed frontend origins |
| `MAIL_*` | Password-reset mail. Use `log` in dev, SMTP in production |

Then run:

```bash
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
npm ci && npm run build
```

### Scheduled tasks

`routes/console.php` schedules `data:purge-expired` daily at 03:00 — it
anonymises invitations that expired more than 90 days ago (guest names, phone
numbers, RSVP names/messages, media). Add the standard cron entry:

```cron
* * * * * cd /path/to/wed-inv && php artisan schedule:run >> /dev/null 2>&1
```

Preview it any time with:

```bash
php artisan data:purge-expired --dry-run
php artisan data:purge-expired --days=90
```

### Logging privacy

Guest links carry a personal token in the query string (`?to=`). Keep it out of
access logs:

- Nginx: log `$uri` (path only), **not** `$request_uri` (includes the query).
- App logs: never log request URLs or the `to` parameter; Laravel's default
  exception context does not include the query string.
- Do not enable verbose query logging in the database driver in production.

### Backups & disaster recovery

Back up two things on a schedule:

1. **Database** — `mysqldump --single-transaction wedding_invitation_v1 | gzip > backup.sql.gz`
2. **Uploaded media** — sync `storage/app/public` (covers, gallery, template
   thumbnails).

Restore order: database first, then media (paths in the database point into the
`public` disk). Test a restore periodically — an untested backup is not a backup.

### Health check

`GET /up` (Laravel's built-in health endpoint) returns 200 when the app boots;
point uptime monitoring at it.

