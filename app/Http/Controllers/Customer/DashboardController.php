<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {}

    public function index(): Response
    {
        return Inertia::render('dashboard/index', [
            'metrics' => $this->dashboardService->getCustomerMetrics(auth()->user()),
        ]);
    }
}
