<?php

namespace App\Repositories;

use App\Models\Invitation;
use App\Models\Order;
use App\Models\Template;
use App\Models\TemplateTier;
use App\Models\User;
use App\Notifications\NewPendingOrderNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Notification;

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
     * True when the invitation has a paid order at or above the given tier
     * level. Paying for a tier unlocks every template in that tier and below.
     */
    public function hasPaidOrderAtLevel(Invitation $invitation, int $level): bool
    {
        return Order::query()
            ->where('invitation_id', $invitation->id)
            ->where('status', 'paid')
            ->where('tier_level', '>=', $level)
            ->exists();
    }

    /**
     * Highest tier level the invitation has actually paid for, if any.
     */
    public function highestPaidLevel(Invitation $invitation): ?int
    {
        $level = Order::query()
            ->where('invitation_id', $invitation->id)
            ->where('status', 'paid')
            ->max('tier_level');

        return $level === null ? null : (int) $level;
    }

    /**
     * Keep a single pending order per invitation and point it at the chosen
     * template, so switching tiers does not pile up stale unpaid rows.
     */
    public function syncPending(Invitation $invitation, Template $template): Order
    {
        $tier = $template->tier;

        $values = [
            'template_id' => $template->id,
            'tier_name' => $tier?->name,
            'tier_level' => $tier?->level,
            'amount' => $tier?->price ?? 0,
        ];

        $pending = Order::query()
            ->where('invitation_id', $invitation->id)
            ->where('status', 'pending')
            ->latest('id')
            ->first();

        if ($pending) {
            $pending->update($values);

            return $pending->refresh();
        }

        $created = Order::create(array_merge($values, [
            'user_id' => $invitation->user_id,
            'invitation_id' => $invitation->id,
            'status' => 'pending',
        ]));

        $this->notifyAdminsOfPending($created);

        return $created;
    }

    /**
     * Tell every active admin that a new pending order needs manual
     * confirmation. Best-effort: a mail failure must not fail order sync.
     */
    protected function notifyAdminsOfPending(Order $order): void
    {
        try {
            $admins = User::where('role', 'admin')->where('status', 'active')->get();
            if ($admins->isNotEmpty()) {
                Notification::send($admins, new NewPendingOrderNotification($order));
            }
        } catch (\Throwable) {
            // Intentionally ignored.
        }
    }

    /**
     * Drop unpaid rows for invitations that no longer need one.
     */
    public function expirePending(Invitation $invitation): void
    {
        Order::query()
            ->where('invitation_id', $invitation->id)
            ->where('status', 'pending')
            ->update(['status' => 'expired']);
    }

    /**
     * A tier price change must reach unpaid orders, but never paid ones:
     * those already store the amount that was actually charged.
     */
    public function refreshPendingForTier(TemplateTier $tier): void
    {
        $templateIds = Template::where('tier_id', $tier->id)->pluck('id');

        if ($templateIds->isEmpty()) {
            return;
        }

        Order::query()
            ->whereIn('template_id', $templateIds)
            ->where('status', 'pending')
            ->update([
                'amount' => $tier->price,
                'tier_name' => $tier->name,
                'tier_level' => $tier->level,
            ]);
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
