<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminDashboardService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        protected AdminDashboardService $adminDashboardService
    ) {}

    public function index(): Response
    {
        return Inertia::render('admin/dashboard', [
            'metrics' => $this->adminDashboardService->getMetrics(),
        ]);
    }
}
