# Wedding Invitation Platform — Backend

Backend for a mini SaaS wedding invitation platform. It exposes a REST API for the public invitation frontend and a customer dashboard, plus a server-rendered admin panel.

## Roles

- **Public (no login):** open invitations via slug, submit RSVPs.
- **Customer (API token):** register/login, manage one invitation, upload media, view incoming RSVPs.
- **Admin (Filament panel):** manage customers, templates, approve invitations, view orders.

## Tech Stack

| Layer | Technology |
|-------|------------|
| Language | PHP 8.3 |
| Framework | Laravel 13 |
| Auth (API) | Laravel Sanctum 4 (token-based) |
| Admin Panel | Filament 5.7 |
| Database | MySQL |

## Project Structure

```
app/
  Http/Controllers/Api/      # Auth, InvitationPublic, CustomerInvitation
  Http/Resources/            # InvitationResource (public-safe fields)
  Models/                    # User, Template, Invitation, Guest, Rsvp, Order
  Policies/                  # InvitationPolicy
  Filament/Resources/        # Templates, Invitations, Users, Orders
bootstrap/app.php            # routing + middleware (statefulApi, guests redirect)
config/cors.php              # allowed origins (Astro dev + prod placeholder)
routes/api.php               # public, auth, and customer routes
database/
  migrations/                # schema for all tables
  seeders/DatabaseSeeder.php # dev users, template, sample invitation
tests/Feature/               # feature tests for all API + panel flows
```

See `AGENTS.md` for the technical summary of phases 0–6, setup commands, dev credentials, API endpoints, and coding conventions.
