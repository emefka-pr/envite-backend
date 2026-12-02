# PROJECT_CONTEXT.md

Deep technical context for the Wedding Invitation backend. Referenced by `AGENTS.md` on demand.

## Architecture Overview

Mini SaaS wedding invitation platform with 3 roles:

- **Public (no login):** open invitation by slug, submit RSVP. Consumed by a separate Astro frontend (REST API only).
- **Customer (session):** register/login, manage one invitation, upload media, view incoming RSVPs.
- **Admin (Inertia/React admin panel):** manage all user accounts (profiles, roles, status), templates, approve invitations, view orders, review audit logs.

## Stack

- PHP 8.3, Laravel 13, MySQL
- Auth: Laravel session guard for the web app; the only API is the public guest
  endpoint (no token auth — Sanctum was removed in R4.2).
- UI: Inertia.js 3 + React 19 + TypeScript + Tailwind CSS 4 + Vite 8.

> **History:** the admin panel used to be Filament. It was removed in commit
> `8556bb2` and replaced with Inertia pages under `resources/js/pages/admin/`.
> Do not reintroduce a server-rendered admin framework.

## Setup & Commands

```bash
composer install
cp .env.example .env
php artisan key:generate
# edit .env: DB_CONNECTION=mysql, DB_DATABASE=wedding_invitation_v1, DB_USERNAME=root, DB_PASSWORD=(empty)
mysql -u root -e "CREATE DATABASE wedding_invitation_v1 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

- Run tests: `php artisan test`
- Format: `./vendor/bin/pint --dirty`
- Sanity check routes: `php artisan route:list --path=api`

## Dev Credentials (SEEDER — dev only, never production)

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@example.com` | `password` |
| Customer | `customer@example.com` | `password` |

Admin panel login: `http://localhost:8000/admin` — only users with `role = admin` can access (via `role.admin` middleware + `verified`).

## Production hardening (2026-12-01)

- **Manual payment strategy:** premium gated by orders. Customer picks a paid template → one `orders` row `pending` → admin confirms manually in `/admin/orders` → `paid` → customer can publish. Admin override: `PUT /admin/invitations/{id}/publish`.
- **Admin audit log:** table `admin_audit_logs` (`actor_id`, `action`, `target_type`, `target_id`, `old_values`, `new_values`, `ip_address`, `user_agent`). Recorded for user update/status, order status, invitation publish, template/tier CRUD, and admin wish visibility. Read-only UI at `/admin/audit-logs`. Secrets (password, token) are never written.
- **Security headers:** `App\Http\Middleware\SecurityHeaders` appended globally (web + api). Config in `config/security.php` (`SECURITY_*` env). Headers: CSP, `Referrer-Policy`, `X-Content-Type-Options`, `X-Frame-Options`, `Permissions-Policy`, HSTS on HTTPS only.
- **Deployment:** see `docs/DEPLOYMENT.md` (release, Supervisor queue worker, scheduler cron, Nginx privacy log format, backup/restore, rollback).
- **CI:** `.github/workflows/ci.yml` (Pint, PHPUnit, ESLint, typecheck, Vite build).

## Notifications & expiry (2026-12-01)

- **Queued transactional mail** (`ShouldQueue`, `tries=3`):
  - `NewRsvpNotification` → owner, only on create (not update).
  - `InvitationPublishedNotification` → owner on customer publish.
  - `InvitationExpiringNotification` → owner via `invitations:remind-expiring` (daily 08:00, once per invitation per day via cache key).
  - `NewPendingOrderNotification` → all active admins when a pending order is created.
- **Auto-expiry:** `InvitationService::setPublished()` fills `expired_at = resepsi_date + 30 days` when publishing with no expiry set.
- **Customer can edit `expired_at`** via `PUT /invitation` (`expired_at` nullable date, `after_or_equal:today`).
- **Admin dashboard** metrics include `expiring_invitations` (published, expiring within 7 days).

## CSV export & QRIS (2026-12-02)

- **CSV export:** `GET /invitation/guests/export` and `GET /invitation/rsvps/export` (customer only, own invitation only, 404 otherwise). UTF-8 BOM, `text/csv`, `Content-Disposition` attachment. Export buttons live in the page headers.
- **QRIS:** `invitations.gift_qris_image` (nullable). `POST /invitation/gift-qris` / `DELETE /invitation/gift-qris` (customer, `image|max:5120`, stored via `ImageUploadService` with `minWidth: 0`, max 1200px WebP). `InvitationResource` exposes `gift_qris_image` as absolute URL or null. Customer form shows QRIS uploader inside the Gift card.

## API Endpoints

> Catatan: API publik di bawah ini adalah satu-satunya API aktif. Tabel "Auth" dan "Customer Dashboard (`auth:sanctum`)" di bawah adalah arsip peninggalan Sanctum dan tidak lagi terdaftar di `routes/api.php`.

## Web Auth & Settings

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| GET | `/settings` | `auth` | standalone settings page (admin & customer) |
| PUT | `/settings/profile` | `auth` | update name/email/phone |
| PUT | `/settings/password` | `auth` | requires `current_password` + confirmed new password |

- Reachable from the topbar user dropdown (under Dark Mode) and from the **Settings** item in the sidebar (both roles).
- The form lives directly on the page (`pages/settings/index.tsx`).
- `SettingsController` → `UserService::updateProfile` / `updatePassword`.

### Public — Invitation (no auth)

| Method | Endpoint | Notes |
|--------|----------|-------|
| GET | `/api/invitations/{slug}` | only `is_published = true`; also accepts `?preview=` for drafts |
| GET | `/api/invitations/{slug}/guest/{code}` | guest by `slug_code` |
| GET | `/api/invitations/{slug}/wishes` | guestbook (requires `?to=`) |
| POST | `/api/invitations/{slug}/rsvp` | rate limited `throttle:5,1`; `attendance: hadir\|tidak_hadir\|ragu` |
| POST | `/api/invitations/{slug}/opened` | envelope open beacon |

### Admin Audit Logs (web, Inertia)

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| GET | `/admin/audit-logs` | admin | read-only list of sensitive admin actions |

### RSVP Monitoring (web, Inertia)

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| GET | `/invitation/rsvps` | customer | customer's own RSVPs; `?attendance=hadir\|tidak_hadir\|ragu`; 15/page |
| PUT | `/invitation/rsvps/{rsvp}/hidden` | customer | hide/show own wish |
| GET | `/admin/invitations/{invitation}` | admin | invitation detail + all RSVPs + invited-guest count |
| PUT | `/admin/invitations/{invitation}/rsvps/{rsvp}/hidden` | admin | hide/show any wish |

### Guests (web, Inertia)

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| GET/POST | `/invitation/guests` | customer | list / add one guest (optional phone) |
| POST | `/invitation/guests/import` | customer | paste a list, max 500, duplicates skipped |
| DELETE | `/invitation/guests/{guest}` | customer | remove own guest |

### Orders & template tiers

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| GET | `/admin/orders` | admin | filter by status |
| PUT | `/admin/orders/{order}/status` | admin | mark `paid`/`failed`/`expired`/`pending` |
| GET/POST | `/admin/tiers` | admin | list / create pricing tiers |
| GET/PUT/DELETE | `/admin/tiers/{tier}` | admin | edit / delete a tier (edit form: `/admin/tiers/{tier}/edit`) |

- Templates are priced by **tier**, not per template: `template_tiers` has
  `name`, `slug`, `level` (unique), `price`, `description`, `is_active`.
  Seeded tiers: Gratis (level 0, Rp 0), Signature (1, Rp 150.000),
  Exclusive (2, Rp 250.000).
- A `paid` order for tier level N unlocks every template with level ≤ N, so
  one payment covers all templates in that tier and below.
- A template whose tier has a price above the highest paid level cannot be
  published; the admin publish route is the override.
- Selecting such a template keeps exactly one `pending` order per invitation
  (it is re-pointed, never duplicated). Switching to a free/already-paid
  template marks the pending order `expired`.
- Orders snapshot `tier_name` and `tier_level`; changing a tier price updates
  unpaid orders only, never `paid` ones.

### Auth

| Method | Endpoint | Notes |
|--------|----------|-------|
| GET/POST | `/forgot-password` | throttled 5/min per email+IP; never reveals whether the address exists |
| GET | `/reset-password/{token}` | reset form |
| POST | `/reset-password` | completes the reset, throttled 5/min per IP |
| GET | `/email/verify/{id}/{hash}` | verify email via signed URL; throttled 6/min per user+IP |
| POST | `/email/verify` | resend verification email; throttled 5/min per user+IP |
| GET | `/email/verify/notice` | Inertia notice page for unverified users |

- **Email verification required** — `User` implements `MustVerifyEmail`; rute customer/admin memakai middleware `verified`, sehingga user unverified di-redirect ke `verification.notice` dan tidak bisa akses dashboard/admin sebelum klik link dari email.
- **Register flow** — `RegisteredUserController` auto-login lalu redirect ke `verification.notice` (bukan ke dashboard). Akun `admin` hasil seeder sudah `markEmailAsVerified()`.
- **Mail** — `config/mail.php` default masih `'log'` untuk dev; production harus set mailer nyata (smtp/ses/postmark/resend) + `APP_URL` publik + SPF/DKIM/DMARC.
- **Password broker** — `config/auth.php` `passwords.users`: `expire 60`, `throttle 60` (eksplisit, default Laravel).
- **Password policy seragam** — semua tempat (register, reset, ganti password di settings) memakai `Rules\Password::defaults()` (`min:8` minimal; versi Laravel ini tidak menolak `12345678` secara default, itu expected).
- **Login error generic (anti-enumeration)** — akun non-aktif (`status != 'active'`) sengaja disamakan dengan kredensial salah: `AuthService::attempt()` return null, controller menampilkan "The provided credentials do not match our records.".
- **Ganti password me-revoke sesi** — `UserService::updatePassword` me-reset `remember_token = Str::random(60)` (sama seperti reset via email) dan menghapus semua sesi lain milik user di tabel `sessions` kecuali sesi saat ini.

- `RsvpRepository` / `RsvpService` own pagination and the summary shape:
  `total`, `hadir`, `tidak_hadir`, `ragu`, `attending_guests`.
- `attending_guests` uses `SUM(COALESCE(guests, 1))`, matching the dashboard rule
  (an attending RSVP without a count counts as one person).
- Shared UI: `resources/js/features/rsvp/*` (summary cards + table) and
  `resources/js/components/shared/pagination.tsx` (Laravel paginator links).
- The admin invitations list exposes **View details** in its `ActionMenu`.

## Business Rules

- **1 customer = 1 invitation** (enforced in `CustomerInvitationController::store`).
- Auto slug: `Str::slug("{groom}-{bride}").Str::random(4)`.
- Ownership enforced at query level (`$request->user()->invitations()->first()`), not just the frontend.
- **Public endpoints only expose published, unexpired invitations.** RSVP and the
  guestbook require a valid `to` token; `to` is the **only** accepted guest
  identifier (never `guest_id`, which is guessable).
- **One RSVP per guest** — a second submission updates the existing row (HTTP
  200, `updated: true`) instead of creating another; `rsvps.guest_id` is unique.
- **Rate limits are token-first** — RSVP is 5/min per guest token plus a looser
  60/min per-IP guard, so guests sharing a venue WiFi do not block each other.
  The open beacon is 20/min per token.
- **Opens are counted per guest, not per page load** — `view_count` only grows
  when a guest presses "Buka Undangan" (`POST .../opened`), so refreshes and
  link-preview crawlers cannot inflate it.
- **Wishes can be moderated** — `rsvps.is_hidden` hides a message from the public
  guestbook without removing it from the statistics.
- **Drafts can be previewed** — `?preview={expires}.{hmac}` is signed with
  `APP_KEY`, valid one hour, slug-bound, and never counts as an open.
- **Uploads validated as `image|max:5120`.**
- **Images are normalised** — min 400px wide, max 40 megapixels, auto-oriented,
  downscaled without upscaling (cover 1600 / gallery 1200), re-encoded to WebP
  quality 80. Re-encoding drops EXIF/GPS. Gallery is capped at 12 photos.
- **Timezone is per invitation** — `invitations.timezone` (WIB/WITA/WIT) drives
  ISO 8601 serialisation with the correct offset, so every browser shows the same
  wall clock. Wall-clock values in the database are unchanged.
- **Media replacement deletes the old file** — uploading a new cover removes the
  previous `invitations/covers/*` file before storing the new one. Covers and
  individual gallery photos can be deleted from `/invitation/edit` (web) or via
  the `DELETE /api/customer/invitation/{cover,gallery/{path}}` endpoints.
  A gallery path is only deleted when it belongs to the caller's invitation.
- **Templates in use cannot be deleted** — `TemplateService::delete()` throws a
  validation error when `template->invitations()->exists()`, so the FK constraint
  never fires and the thumbnail file is preserved.
- **RSVP works without a guest token** — `guest_id` is optional. A guest opening
  the invitation without `?to=` can still submit an RSVP; it is stored with
  `guest_id = null` and does not update any guest row.
- **The dashboard shares guest links only** — since the public API requires a
  valid `?to=` token, `metrics.invitation.preview_url` is built from the first
  guest's `slug_code` and is `null` when the invitation has no guests yet.
- **`GET /api/invitations/{slug}/guest/{code}` returns a safe subset** (`id`,
  `name`, `slug_code`, `is_attending`) — never `invitation_id` or timestamps.
- **App timezone is `Asia/Jakarta`** (`APP_TIMEZONE`, default in `config/app.php`). Customers type wall-clock time into `DateTimeInput`; it is stored and rendered back unchanged in the dashboard. `InvitationResource` serializes datetimes as UTC (`10:00 WIB` → `03:00Z`), so a browser in WIB renders the original wall time. Changing this timezone reinterprets existing rows — reseed dev data with `migrate:fresh --seed`.
- **Templates are priced by tier** — `template_tiers` holds `name`, `slug`, `level` (unique), `price`, `description`, `is_active`; `templates.tier_id` is required and defaults to the free tier. A paid order at level N unlocks every template with level ≤ N. Admin confirms payment manually (no gateway yet); a pending order is created automatically when a customer picks an unlocked-by-nothing paid tier.
- **Gift data is optional** — `invitations.gift_accounts` is a JSON array (max 4) of `{type: bank|ewallet, label?, bank_name, account_number, account_holder}`, plus `gift_address` (text). Empty rows are dropped in `UpdateInvitationRequest::prepareForValidation()`. Both fields are exposed by `InvitationResource` and rendered by `GiftSection.astro` only when at least one account or an address is present. Account numbers are strings so leading zeros survive.
- **Customers can publish their own invitation** — `PUT /invitation/publish` (`customer.invitation.publish`, body `is_published: bool`) → `InvitationService::setPublishedForUser()`. Exposed on both the dashboard and `/invitation/edit`. The admin route remains for moderation.
- **Expiry is enforced** — public endpoints (`show`, `showGuest`, `showWishes`, `storeRsvp`) all query `Invitation::publiclyVisible()`: `is_published = true` **and** `expired_at` null or `>= today`. The expiry date itself is inclusive.
- **RSVP guest count is persisted** — `rsvps.guests` (unsigned tinyint, nullable) is only filled when `attendance = hadir`; the API validates `1..20`. The dashboard's "Attending" stat sums it (`attending_guests`).

## Coding Conventions & Gotchas (Critical)

### Eloquent models (Laravel 12+ style)

Models use **PHP attributes** instead of properties:

```php
#[Fillable(['name', 'email', ...])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
```

- Fillable → `#[Fillable([...])]`
- Hidden → `#[Hidden([...])]`
- Casts → `protected function casts(): array { return [...]; }` (NOT a `$casts` property)

### API resource wrapping

`JsonResource::withoutWrapping()` is called in `AppServiceProvider::boot()`. API responses are **NOT** wrapped in a `data` key — tests assert top-level fields.

### User model

- Plain `Authenticatable` with `Notifiable`; there is no API token trait.

### UI structure (Inertia)

Pages live in `resources/js/pages/`:

```
auth/{login,register,forgot-password,reset-password}.tsx
dashboard/index.tsx
invitation/{create,edit,guests,rsvps}.tsx
admin/{dashboard,users,templates,templates/create,templates/edit,
       invitations,invitations/show,orders}.tsx
settings/index.tsx
```

Shared building blocks: `components/ui/*` (primitives), `components/shared/*`
(ActionMenu, Pagination, PageHeader, Sidebar, Topbar), `features/*`
(stat-card, gift-accounts-field, rsvp/, templates/).

### UI conventions

- **Table action columns** must use `ActionMenu` from `@/components/shared/action-menu` — never a row of separate buttons. It renders a single "Action" button opening an `Edit`/`Delete`/etc. menu, portal-mounted so it is not clipped by `overflow-x-auto` table wrappers.
  ```tsx
  const actions: ActionMenuItem[] = [
    { label: 'Edit', icon: Pencil, onSelect: () => setEditing(row) },
    { label: 'Delete', icon: Trash2, variant: 'destructive', onSelect: () => handleDelete(row.id) },
  ]
  <td className="py-3"><ActionMenu items={actions} /></td>
  ```
  Used in `admin/users.tsx`, `admin/templates.tsx`, `admin/invitations.tsx`.

- **Form fields** use the shared UI components, never raw HTML with hand-copied classes:
  - Text/email/number/file → `Input` (`@/components/ui/input`).
  - Date & time → `DateTimeInput` (`@/components/ui/datetime-input`), a thin `Input` wrapper that sets `type="datetime-local"` and `color-scheme` (without it the native calendar icon is invisible in dark mode). Pass `error={errors.field}` and render the message below the field.
  - Password → `PasswordInput` (`@/components/ui/password-input`).
  - Dropdown → `Combobox` (`@/components/ui/combobox`), a Select2-style searchable dropdown with a portal-mounted panel, optional search (`searchable`, default `true`), and full keyboard navigation. Pass `options={[{ value, label }]}` and `onChange={(value) => ...}`; set `searchable={false}` for short lists.
  - All accept an `error?: string` prop that turns the border destructive.

### Auth / middleware

- `bootstrap/app.php`: web routes use the session guard; the `api` group only
  serves the public guest endpoint. Guests are redirected to `null` for `api/*`
  so unauthenticated API calls answer 401 JSON instead of a 500.
- Customer routes use `auth` + `role.customer`; admin routes use `auth` +
  `role.admin`.
- CORS in `config/cors.php` allows `APP_URL`, `http://localhost:4321` (Astro dev)
  and a production placeholder to replace.

## Key Files & Relations

- Models: `User` hasMany `Invitation`/`Order`; `Template` hasMany `Invitation`; `Invitation` belongsTo `User`/`Template`, hasMany `Guest`/`Rsvp`; `Guest` belongsTo `Invitation`, hasOne `Rsvp`; `Rsvp` belongsTo `Invitation`/`Guest`; `Order` belongsTo `User`/`Invitation`/`Template`.
- Controllers: `app/Http/Controllers/Api/InvitationPublicController` (guest API) plus the `Customer/` and `Admin/` Inertia controllers.
- Resource: `app/Http/Resources/InvitationResource` (public-safe fields, excludes `user_id`/`id`/`view_count`).
- Policy: `app/Policies/InvitationPolicy` (`view`/`update`/`delete` allow owner or admin).
- Admin pages: `resources/js/pages/admin/*` (users, templates, invitations, orders).

## Admin User Management

`/admin/users` lists **all** accounts (`role` = admin or customer), not just customers.

- `PUT /admin/users/{user}` (`admin.users.update`) — update `name`, `email`, `phone`, `role`, and optional `password` (with `password_confirmation`; blank = keep current).
- `PUT /admin/users/{user}/status` (`admin.users.status`) — update `status`.
- Guard rails (in `UserService`): an admin cannot change their own role, cannot demote/suspend the last admin, and cannot change their own status. Violations throw `ValidationException` (field-level errors, shown inline).
- Account deletion is intentionally out of scope.

## Admin Template Management

`/admin/templates` is a list-only page with a **New Template** button; create and edit each live on their own page.

- `GET /admin/templates` (`admin.templates.index`) — table of all templates + ActionMenu (Edit / Delete).
- `GET /admin/templates/create` (`admin.templates.create`) — standalone create form (`pages/admin/templates/create.tsx`).
- `POST /admin/templates` (`admin.templates.store`) — create (multipart for `thumbnail`).
- `GET /admin/templates/{template}/edit` (`admin.templates.edit`) — standalone edit form (`pages/admin/templates/edit.tsx`).
- `PUT /admin/templates/{template}` (`admin.templates.update`) / `DELETE` (`admin.templates.destroy`).
- `component_slug` must match the template folder name in the Astro frontend.

## Customer Template Selection

Customers pick a template from a **card gallery**, not a plain dropdown.

- Reusable components: `resources/js/features/templates/template-card.tsx` and `template-gallery.tsx` (grid + empty state, selected card highlighted with a check + ring).
- `/invitation/create` renders the gallery, then the couple-name form.
- `/invitation/edit` has a **Template** card showing the active template (thumbnail + name) and a **Change Template** button that reveals the gallery inline; saving sends `template_id` alone via `PUT /invitation`.
- `TemplateRepository::getActive()` returns active templates with their tier
  (`id, name, slug, category, tier{id,name,slug,level,price}, thumbnail, preview_url`),
  sorted by tier level then name, and is passed as `templates` to both pages.
  Templates whose tier is inactive are excluded.
- The gallery is one dense grid of every template (ordered by tier, then name);
  each card carries its own tier badge and price, so tiers stay readable without
  section headers. Columns follow the **container**, not the viewport
  (`@min-[520px]:grid-cols-2 @min-[840px]:grid-cols-3 @min-[1120px]:grid-cols-4`),
  because the gallery is rendered inside cards of different widths on the create
  and edit pages. Per-tier sections used to leave a single narrow column of cards
  with two empty cells at desktop width.
- Thumbnails are served from `/storage/{path}`; the **Preview** button opens `preview_url` in a new tab (falls back to "Preview belum tersedia." when empty).
- Template changes are allowed at any time. Switching to a template whose tier
  is not covered by a paid order unpublishes the invitation until the order is
  marked paid (R2).

## Invitation Media Upload (customer)

`/invitation/edit` splits cover and gallery into a **Media** section with
drag-and-drop pickers, instant previews and animated upload feedback (no extra
library — everything is Inertia `useForm` + CSS keyframes).

- `components/ui/dropzone.tsx` — reusable picker: click, keyboard
  (`Enter`/`Space`), drag & drop, `error` prop (red + shake), disabled state.
  It keeps a hidden `<input type="file">` so `accept`/`multiple` still work.
- `features/invitation/cover-image-uploader.tsx` — single image. Selected file
  is previewed from an object URL at full size, an overlay shows the upload
  percentage, and a success chip confirms the replacement.
- `features/invitation/gallery-uploader.tsx` — multi image. Pending photos get
  their own thumbnail grid with per-file remove, then upload as one batch; the
  photos that were just appended animate in (staggered, index-aware).
- `features/invitation/media-limits.ts` — client mirror of the server rules
  (`5MB`, `12` gallery photos) plus `formatBytes` / progress helpers. The server
  (`UploadCoverRequest`, `UploadGalleryRequest`, `InvitationService::MAX_GALLERY`)
  remains authoritative.
- `features/invitation/upload-progress.tsx` — progress bar with shimmer sweep +
  indeterminate mode, and the success chip.
- Animations live in `resources/css/app.css` as `--animate-*` theme tokens
  (`fade-in`, `fade-in-up`, `pop-in`, `success-pop`, `shake`, `shimmer`); pair
  them with `motion-reduce:animate-none` (already done in the components).
- Server errors still surface inline (`errors.cover`, `errors.gallery`,
  `errors.gallery.*`), and existing photos/cover keep their delete buttons with
  a loading state while the delete request runs.

