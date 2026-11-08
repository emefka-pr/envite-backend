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
     * Premium templates require a paid order before the invitation may be
     * published. Free templates are always allowed.
     */
    public function templateRequiresPayment(Invitation $invitation): bool
    {
        return (bool) $invitation->template?->is_premium;
    }

    public function isPaidForCurrentTemplate(Invitation $invitation): bool
    {
        if (! $this->templateRequiresPayment($invitation)) {
            return true;
        }

        return $this->orders->hasPaidOrderFor($invitation, $invitation->template_id);
    }

    /**
     * Create the pending order when a premium template is selected.
     * Free templates never create an order.
     */
    public function syncPendingOrderFor(Invitation $invitation): ?Order
    {
        $template = $invitation->template;

        if (! $template || ! $template->is_premium) {
            return null;
        }

        // Already paid for this exact template: nothing to create.
        if ($this->orders->hasPaidOrderFor($invitation, $template->id)) {
            return null;
        }

        return $this->orders->firstOrCreatePending($invitation, $template);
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
