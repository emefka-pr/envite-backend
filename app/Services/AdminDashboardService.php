<?php

namespace App\Services;

use App\Repositories\AdminDashboardRepository;

class AdminDashboardService
{
    public function __construct(
        protected AdminDashboardRepository $adminDashboardRepository
    ) {}

    public function getMetrics(): array
    {
        return $this->adminDashboardRepository->getMetrics();
    }
}
