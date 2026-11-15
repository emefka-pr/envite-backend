<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\Order;
use App\Models\Template;
use App\Repositories\OrderRepository;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        protected OrderRepository $orders
    ) {}

    public function list(?string $status = null, int $perPage = 10)
    {
        return $this->orders->paginate($status, $perPage);
    }

    public function find(int $id): ?Order
    {
        return $this->orders->find($id);
    }

    /**
     * Templates are priced by tier: a free tier never needs an order.
     */
    public function templateRequiresPayment(Invitation $invitation): bool
    {
        return (bool) $invitation->template?->requiresPayment();
    }

    /**
     * A paid order for tier level N unlocks every template with level <= N,
     * so a customer who already paid for Exclusive stays published when they
     * switch to Signature or a free template.
     */
    public function isPaidForCurrentTemplate(Invitation $invitation): bool
    {
        if (! $this->templateRequiresPayment($invitation)) {
            return true;
        }

        return $this->orders->hasPaidOrderAtLevel(
            $invitation,
            (int) $invitation->template->tier->level
        );
    }

    /**
     * Keep exactly one pending order in step with the selected template.
     * No order is needed when the tier is free or already paid for.
     */
    public function syncPendingOrderFor(Invitation $invitation): ?Order
    {
        $invitation->loadMissing('template.tier');

        $template = $invitation->template;

        if (! $template) {
            return null;
        }

        if (! $template->requiresPayment()
            || $this->orders->hasPaidOrderAtLevel($invitation, (int) $template->tier->level)) {
            $this->orders->expirePending($invitation);

            return null;
        }

        return $this->orders->syncPending($invitation, $template);
    }

    /**
     * Admin-only manual confirmation (the payment gateway will replace this).
     */
    public function markStatus(Order $order, string $status, ?string $paymentMethod = null): Order
    {
        if (! in_array($status, ['pending', 'paid', 'failed', 'expired'], true)) {
            throw ValidationException::withMessages([
                'status' => ['Status order tidak dikenal.'],
            ]);
        }

        return $this->orders->updateStatus($order, $status, $paymentMethod);
    }

    public function latestForInvitation(Invitation $invitation): ?Order
    {
        return $this->orders->latestForInvitation($invitation);
    }
}
