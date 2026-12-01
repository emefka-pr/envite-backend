<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogs
    ) {}

    public function index(): Response
    {
        $paginator = $this->auditLogs->latest()->through(fn ($log) => [
            'id' => $log->id,
            'actor_name' => $log->actor?->name,
            'actor_email' => $log->actor?->email,
            'action' => $log->action,
            'target_type' => $log->target_type ? class_basename($log->target_type) : null,
            'target_id' => $log->target_id,
            'old_values' => $log->old_values,
            'new_values' => $log->new_values,
            'ip_address' => $log->ip_address,
            'created_at' => $log->created_at?->format('Y-m-d H:i'),
        ]);

        return Inertia::render('admin/audit-logs', [
            'logs' => $paginator,
        ]);
    }
}
