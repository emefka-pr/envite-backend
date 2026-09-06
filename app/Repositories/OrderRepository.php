<?php

namespace App\Repositories;

use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrderRepository
{
    public function paginate(?string $status = null, int $perPage = 10): LengthAwarePaginator
    {
        return Order::query()
            ->with(['user:id,name', 'template:id,name'])
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }
}
