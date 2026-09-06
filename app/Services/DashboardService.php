<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\DashboardRepository;

class DashboardService
{
    public function __construct(
        protected DashboardRepository $dashboardRepository
    ) {}

    public function getCustomerMetrics(User $user): array
    {
        return $this->dashboardRepository->getCustomerMetrics($user);
    }
}
