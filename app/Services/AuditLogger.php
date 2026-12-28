<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public static function log(
        string $module,
        string $action,
        ?object $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $fieldName = null
    ): void {
        try {
            $request = request();
            AuditLog::create([
                'user_id' => Auth::id(),
                'module' => $module,
                'action' => $action,
                'auditable_type' => $auditable ? get_class($auditable) : null,
                'auditable_id' => $auditable?->id ?? null,
                'field_name' => $fieldName,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
            ]);
        } catch (\Throwable $e) {
            // Do not break user flows if audit logging fails during partial migrations
        }
    }
}
