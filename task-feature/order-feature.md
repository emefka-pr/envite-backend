# Feature: Order Management (Example)

Example spec showing how a feature document is structured. This is a placeholder illustration, not an actual pending requirement.

## Goal

Let a customer purchase a premium invitation template and let admins track those orders in the panel.

## Context & Motivation

Currently customers can only pick any active template when creating an invitation. Premium templates exist (`is_premium = true`, `price`) but there is no purchase flow. The `orders` table already exists (`status: pending|paid|failed|expired`).

## Requirements

- [ ] Customer can create an order for a `template_id` when their invitation is not yet created (or when switching to a premium template).
- [ ] Order fields: `user_id`, `invitation_id` (nullable), `template_id`, `amount`, `status`, `payment_method`, `paid_at`.
- [ ] Creating an order does not automatically publish the invitation; publishing still requires admin approval.

## API / Endpoints (if any)

| Method | Endpoint | Auth | Notes |
|--------|----------|------|-------|
| POST | `/api/customer/order` | Bearer | Create an order for a template |
| GET | `/api/customer/order` | Bearer | List the user's orders |

## Data Model Changes (if any)

- `orders` table already exists — no migration required unless adding a `payment_reference` column for a payment gateway.

## Admin Panel Changes (if any)

- `OrderResource` already exists (read-only). Add a `status` badge filter (already present). Optionally allow marking `paid`.

## Definition of Done (acceptance criteria)

- [ ] Customer can create an order with a valid active template.
- [ ] Amount is taken from the template's `price` (0/null for non-premium).
- [ ] Order is visible in the admin panel.
- [ ] Tests written and passing (`php artisan test`).

## Files / Areas Affected

- `app/Http/Controllers/Api/OrderController.php` (new)
- `routes/api.php`
- `tests/Feature/OrderTest.php` (new)

## Open Questions

- Which payment gateway (manual / Midtrans / Xendit)? — blocks `payment_reference` design.
