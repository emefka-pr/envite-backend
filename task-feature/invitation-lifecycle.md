# Feature: Invitation Lifecycle & RSVP Guest Count

Three related gaps closed after the gift-accounts work.

## Goal

1. Customers can publish/unpublish their own invitation.
2. `expired_at` actually hides an invitation from guests.
3. The RSVP guest count is persisted instead of being discarded.

## Context & Motivation

- Publishing was admin-only even though `InvitationPolicy::update()` already
  allows the owner; the dashboard showed a "Draft" badge with no way to change it.
- `invitations.expired_at` existed but was never read by any public endpoint, so
  expired invitations stayed reachable forever.
- Both RSVP forms collect "Jumlah Tamu" and send it, but `rsvps` had no column.

## Requirements

- [x] `PUT /invitation/publish` (customer, own invitation only) with
      `is_published: boolean`; surfaced on the dashboard and `/invitation/edit`.
- [x] Public visibility = `is_published` AND (`expired_at` null OR `>= today`),
      applied to `show`, `showGuest`, `showWishes`, and `storeRsvp`.
- [x] `rsvps.guests` nullable tinyint, filled only for `hadir` (validated 1..20).
- [x] Dashboard shows total attending guests.

## Data Model Changes

- New migration: `2026_10_18_000001_add_guests_to_rsvps_table.php` →
  `rsvps.guests` (unsigned tinyint, nullable, after `attendance`).
- `Rsvp` — `guests` fillable + `integer` cast.
- `Invitation::scopePubliclyVisible()` on the model.

## API / Endpoints

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| PUT | `/invitation/publish` | customer session | `is_published: bool`; errors keyed `invitation` when none exists |
| POST | `/api/invitations/{slug}/rsvp` | none | now accepts optional `guests` (1..20, `hadir` only) |

## Definition of Done

- [x] Customer can publish and unpublish their own invitation; admins cannot use
      the customer route.
- [x] Expired invitations return 404 from every public endpoint, including the
      expiry day still being visible.
- [x] Guest count round-trips; ignored for non-attending RSVPs; invalid values 422.
- [x] `php artisan test` passes (130 tests).

## Files / Areas Affected

- `app/Models/Invitation.php`, `app/Models/Rsvp.php`
- `app/Services/InvitationService.php`
- `app/Http/Controllers/Customer/InvitationController.php`
- `app/Http/Controllers/Api/InvitationPublicController.php`
- `app/Http/Requests/Customer/SetInvitationPublishRequest.php` (new)
- `app/Repositories/DashboardRepository.php`
- `routes/web.php`
- `resources/js/pages/{dashboard/index,invitation/edit}.tsx`,
  `resources/js/types/index.ts`
- Frontend repo: `src/components/sections/RsvpSection.tsx`,
  `src/templates/game/modals/RsvpForm.tsx`, `src/lib/api.ts`, `README.md`

## Open Questions

- None. A future task could add an expiry-date picker for customers; the column
  is currently only editable by admin/seed data.
