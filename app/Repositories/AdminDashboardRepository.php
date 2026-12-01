<?php

namespace App\Repositories;

use App\Models\Invitation;
use App\Models\Order;
use App\Models\User;

class AdminDashboardRepository
{
    /**
     * Published invitations expiring within the next 7 days (most urgent first).
     */
    public function expiringWithinDays(int $days = 7, int $limit = 10): array
    {
        return Invitation::query()
            ->with('user:id,name,email')
            ->where('is_published', true)
            ->whereNotNull('expired_at')
            ->whereDate('expired_at', '>=', today())
            ->whereDate('expired_at', '<=', today()->addDays($days))
            ->orderBy('expired_at')
            ->limit($limit)
            ->get()
            ->map(fn (Invitation $invitation) => [
                'id' => $invitation->id,
                'slug' => $invitation->slug,
                'groom_name' => $invitation->groom_name,
                'bride_name' => $invitation->bride_name,
                'customer_name' => $invitation->user?->name,
                'customer_email' => $invitation->user?->email,
                'expired_at' => $invitation->expired_at?->format('Y-m-d'),
            ])
            ->all();
    }

    public function getMetrics(): array
    {
        return [
            'total_customers' => User::where('role', 'customer')->count(),
            'total_invitations' => Invitation::count(),
            'published_invitations' => Invitation::where('is_published', true)->count(),
            'pending_orders' => Order::where('status', 'pending')->count(),
            'total_revenue' => (float) Order::where('status', 'paid')->sum('amount'),
            'expiring_invitations' => $this->expiringWithinDays(),
        ];
    }
}
