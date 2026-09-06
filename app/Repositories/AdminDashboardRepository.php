<?php

namespace App\Repositories;

use App\Models\Invitation;
use App\Models\Order;
use App\Models\User;

class AdminDashboardRepository
{
    public function getMetrics(): array
    {
        return [
            'total_customers' => User::where('role', 'customer')->count(),
            'total_invitations' => Invitation::count(),
            'published_invitations' => Invitation::where('is_published', true)->count(),
            'pending_orders' => Order::where('status', 'pending')->count(),
            'total_revenue' => (float) Order::where('status', 'paid')->sum('amount'),
        ];
    }
}
