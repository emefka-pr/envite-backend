# Feature: Rekening & Hadiah (Gift Accounts)

Optional gift section for the public invitation: bank accounts, e-wallets, and a
physical gift address.

## Goal

Let customers publish how guests can send a gift (transfer / e-wallet / shipping
address), and let guests see it with a one-click copy button on the invitation.

## Context & Motivation

- `invitations` has no gift columns; `InvitationResource` exposes none; the
  customer dashboard has no inputs; no Astro template renders a gift section.
- A digital gift section is standard in Indonesian digital invitations, so its
  absence is a functional gap rather than a nice-to-have.

## Requirements

- [x] Optional `gift_accounts` JSON array (max 4 entries) and `gift_address` text.
- [x] Each account: `type` (`bank`|`ewallet`), optional `label`, `bank_name`,
      `account_number`, `account_holder`. Account numbers stored as strings.
- [x] Empty rows submitted from the dashboard are dropped before validation.
- [x] Customer dashboard: add/edit/remove accounts and the address on `/invitation/edit`.
- [x] Public API exposes both fields; section hidden when empty.
- [x] Render the gift section in `classic-elegant`, `javanese-elegant`, and
      `mini-game` (classic fallback + a dedicated game zone).

## API / Endpoints (if any)

No new endpoints. `PUT /api/customer/invitation` and `PUT /invitation` accept the
new fields; `GET /api/invitations/{slug}?to=` returns them.

## Data Model Changes

- Migration `2026_10_18_000000_add_gift_fields_to_invitations_table.php`:
  - `gift_accounts` JSON nullable
  - `gift_address` text nullable

```json
[
  {
    "type": "bank",
    "label": "Mempelai Pria",
    "bank_name": "BCA",
    "account_number": "1234567890",
    "account_holder": "Budi Santoso"
  }
]
```

## Admin Panel Changes

None. Admin still only lists/publishes invitations.

## Definition of Done (acceptance criteria)

- [x] Customer can save 2 accounts + address, and they persist.
- [x] Clearing all accounts removes the section from the public invitation.
- [x] Invalid `type` and more than 4 entries are rejected (422 / inline errors).
- [x] Tests written and passing (`php artisan test`).

## Files / Areas Affected

- `database/migrations/2026_10_18_000000_add_gift_fields_to_invitations_table.php`
- `app/Models/Invitation.php`
- `app/Http/Requests/Customer/UpdateInvitationRequest.php`
- `app/Http/Controllers/Api/CustomerInvitationController.php`
- `app/Http/Controllers/Customer/InvitationController.php`
- `app/Http/Resources/InvitationResource.php`
- `database/seeders/DatabaseSeeder.php`
- `resources/js/types/index.ts`
- `resources/js/features/invitation/gift-accounts-field.tsx`
- `resources/js/pages/invitation/edit.tsx`
- Frontend repo: `src/lib/api.ts`, `src/lib/gift.ts`,
  `src/components/sections/GiftSection.astro`,
  `src/components/sections/GiftAccounts.tsx`, template files, game zone files.

## Open Questions

- QRIS image upload is deferred (could reuse the `uploadCover` pattern).
