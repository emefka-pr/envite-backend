# Feature: Mini-Game Template (Pixel-Art Wedding Adventure)

Public guestbook endpoint + template registration required by the new
`mini-game` Astro template.

## Goal

The Astro frontend (`C:\Project\wed-inv-frontend`) ships a new template,
`component_slug = "mini-game"`, that presents the invitation as a 2D
side-scrolling pixel-art adventure. Guests walk between signboards; each opens
a modal with wedding information.

Two backend touch-points are needed for the template to be selectable and for
the guestbook to show persisted data instead of dummy content.

## Context & Motivation

- `TemplateSeeder` currently seeds `classic-elegant` and `javanese-elegant`
  only, so `mini-game` cannot be selected by a customer.
- The frontend guestbook previously used hardcoded dummy wishes. The RSVP
  messages are already persisted in the `rsvps` table, but there is no public
  read endpoint, so guests can never see each other's wishes.

No schema change is required — RSVP messages are already stored.

## Requirements

- [x] Seed a `mini-game` template row (`component_slug = mini-game`).
- [x] Expose a public, read-only list of RSVP wishes for an invitation.
- [x] Throttle the new endpoint and restrict it to published invitations.
- [x] Never expose guest ids, emails, or other private columns.

## API / Endpoints (if any)

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| GET | `/api/invitations/{slug}/wishes` | guest token `?to=` (same as `show`) | Returns persisted RSVP messages, newest first, max 100. Throttled `60,1`. |

Response:

```json
{
  "wishes": [
    { "id": 12, "name": "Budi", "message": "Barakallahu lakuma...", "attendance": "hadir" }
  ]
}
```

Returns `404` when the invitation is missing/not published or the `?to=` guest
token is invalid (consistent with `GET /api/invitations/{slug}`).

## Data Model Changes (if any)

None.

## Admin Panel Changes (if any)

None.

## Definition of Done (acceptance criteria)

- [x] `mini-game` appears in the template gallery after `php artisan db:seed --class=TemplateSeeder`.
- [x] `GET /api/invitations/{slug}/wishes?to=CODE` returns persisted wishes.
- [x] Astro client forwards the guest token (`fetchWishes(slug, token)`), so the
      guestbook is no longer silently empty; failures now show a retry state.
- [ ] Test added in `tests/Feature` (recommended follow-up).

## Files / Areas Affected

- `database/seeders/TemplateSeeder.php`
- `app/Http/Controllers/Api/InvitationPublicController.php`
- `routes/api.php`

## Open Questions

- Should the guestbook require the `?to=` token, or be public by slug? Current
  implementation requires the token, matching the privacy model of
  `GET /api/invitations/{slug}`.
- `guests` count on RSVP is collected by the UI but not persisted (no column
  yet). Add an `rsvps.guests` column if per-party counts are wanted.
- Optional richer profile data (parents, Instagram, milestones, venue name,
  custom map image) would make the game fully data-driven. Suggested resource
  additions, all optional: `groom_parents`, `bride_parents`,
  `groom_instagram`, `bride_instagram`, `milestones`, `venue_name`,
  `max_guests`, `game_map_url`.
