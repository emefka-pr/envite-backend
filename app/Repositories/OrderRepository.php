<?php

namespace App\Repositories;

use App\Models\Invitation;
use App\Models\Order;
use App\Models\Template;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrderRepository
{
    public function paginate(?string $status = null, int $perPage = 10): LengthAwarePaginator
    {
        return Order::query()
            ->with(['user:id,name', 'template:id,name'])
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function find(int $id): ?Order
    {
        return Order::with(['user:id,name,email', 'template:id,name', 'invitation:id,slug'])->find($id);
    }

    /**
     * True when the invitation has a paid order for the given template.
     */
    public function hasPaidOrderFor(Invitation $invitation, ?int $templateId): bool
    {
        if ($templateId === null) {
            return false;
        }

        return Order::query()
            ->where('invitation_id', $invitation->id)
            ->where('template_id', $templateId)
            ->where('status', 'paid')
            ->exists();
    }

    /**
     * Create the pending order for a premium template choice, without
     * duplicating an existing unpaid order for the same invitation+template.
     */
    public function firstOrCreatePending(Invitation $invitation, Template $template): Order
    {
        $order = Order::query()->firstOrCreate(
            [
                'invitation_id' => $invitation->id,
                'template_id' => $template->id,
                'status' => 'pending',
            ],
            [
                'user_id' => $invitation->user_id,
                'amount' => $template->price ?? 0,
            ]
        );

        // A previously failed/expired order should be reusable rather than
        // piling up new rows on every template switch.
        if (! $order->wasRecentlyCreated) {
            $order->update(['amount' => $template->price ?? 0]);
        }

        return $order;
    }

    /**
     * The most relevant order for an invitation (paid first, then pending).
     */
    public function latestForInvitation(Invitation $invitation): ?Order
    {
        return Order::query()
            ->where('invitation_id', $invitation->id)
            ->orderByRaw(
                "CASE status WHEN 'paid' THEN 0 WHEN 'pending' THEN 1 WHEN 'failed' THEN 2 ELSE 3 END"
            )
            ->latest()
            ->first();
    }

    public function updateStatus(Order $order, string $status, ?string $paymentMethod = null): Order
    {
        $order->status = $status;
        $order->payment_method = $paymentMethod ?? $order->payment_method;
        $order->paid_at = $status === 'paid' ? now() : null;
        $order->save();

        return $order->refresh();
    }
}
