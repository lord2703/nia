<?php
namespace App\Helpers;

use App\Models\AuditLog;

class AuditHelper
{
    public static function log(
        string $action,
        string $module,
        string $description,
        ?int $performedBy = null
    ): void {
        try {
            AuditLog::create([
                'action'       => $action,
                'module'       => $module,
                'description'  => $description,
                'performed_by' => $performedBy,
                'ip_address'   => request()->ip(),
                'created_at'   => now(),
            ]);
        } catch (\Throwable $e) {
            \Log::error('AuditHelper::log failed: ' . $e->getMessage());
        }
    }
}