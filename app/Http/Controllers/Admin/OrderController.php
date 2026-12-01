<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SetOrderStatusRequest;
use App\Services\AuditLogService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
        protected AuditLogService $auditLogs
    ) {}

    public function index(): Response
    {
        $status = request()->query('status');

        $paginator = $this->orderService->list(
            in_array($status, ['pending', 'paid', 'failed', 'expired']) ? $status : null
        )->through(fn ($order) => [
            'id' => $order->id,
            'user_name' => $order->user?->name,
            'template_name' => $order->template?->name,
            'amount' => $order->amount,
            'status' => $order->status,
            'payment_method' => $order->payment_method,
            'paid_at' => $order->paid_at?->format('Y-m-d H:i'),
            'created_at' => $order->created_at->format('Y-m-d'),
        ]);

        return Inertia::render('admin/orders', [
            'orders' => $paginator,
            'filter' => $status,
        ]);
    }

    public function setStatus(SetOrderStatusRequest $request, int $id): RedirectResponse
    {
        $order = $this->orderService->find($id);

        abort_unless($order !== null, 404);

        $old = ['status' => $order->status, 'payment_method' => $order->payment_method];
        $this->orderService->markStatus(
            $order,
            $request->validated('status'),
            $request->validated('payment_method'),
        );
        $this->auditLogs->record(
            $request->user(),
            'order.status_updated',
            $order->refresh(),
            $old,
            ['status' => $order->status, 'payment_method' => $order->payment_method],
            $request
        );

        return back()->with('success', 'Order status updated.');
    }
}
