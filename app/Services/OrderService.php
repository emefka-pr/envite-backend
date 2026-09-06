<?php

namespace App\Services;

use App\Repositories\OrderRepository;

class OrderService
{
    public function __construct(
        protected OrderRepository $orders
    ) {}

    public function list(?string $status = null, int $perPage = 10)
    {
        return $this->orders->paginate($status, $perPage);
    }
}
