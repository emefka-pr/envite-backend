<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogService
{
    /**
     * Record a sensitive admin action.
     *
     * Only scalar/JSON-safe values are expected in $oldValues/$newValues.
     * Secrets (passwords, tokens) must never be passed here.
     */
    public function record(
        User $actor,
        string $action,
        ?Model $target = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?Request $request = null
    ): AuditLog {
        $request ??= request();

        return AuditLog::create([
            'actor_id' => $actor->id,
            'action' => $action,
            'target_type' => $target?->getMorphClass(),
            'target_id' => $target?->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    /**
     * Latest audit entries, newest first.
     */
    public function latest(int $perPage = 20)
    {
        return AuditLog::with('actor:id,name,email')
            ->latest('id')
            ->paginate($perPage);
    }
}
