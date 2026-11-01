<?php
namespace App\Helpers;

use App\Models\AuditLog;

class AuditHelper
{
    // "contact: 0917 → 0918; status: Active → Inactive" for the fields that actually changed, so an Edit
    // entry in the Audit Trail shows the old and new values. Passwords and lists (the land table) only show as "changed".
    public static function changes(array $before, array $after, array $secret = ['password']): string
    {
        $parts = [];
        foreach ($after as $field => $new) {
            $old = $before[$field] ?? null;
            $isList = is_array($old) || is_array($new);
            if ($isList) {
                $same = $old == $new;
            } else {
                $same = (is_numeric($old) && is_numeric($new)) ? (float) $old === (float) $new : (string) $old === (string) $new;
            }
            if ($same) {
                continue;
            }
            $parts[] = ($isList || in_array($field, $secret, true)) ? "{$field}: changed" : $field . ': ' . self::show($old) . ' → ' . self::show($new);
        }

        return $parts ? implode('; ', $parts) : 'no changes';
    }

    private static function show($value): string
    {
        return ($value === null || $value === '') ? '(blank)' : mb_strimwidth((string) $value, 0, 80, '…');
    }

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