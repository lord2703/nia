<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LoginLog;
use App\Models\PendingRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session; 
 
class AuditController extends Controller
{
    public function index(Request $request)
    {
        $pending_reg_count = PendingRegistration::where('review_status', 'pending')->count();
        $per_page          = 10;
        $current_page      = max(1, (int)$request->input('page', 1));
        $type              = (string) $request->input('type', 'all');

        $base = DB::table('audit_logs as al')
            ->leftJoin('admin_users as u', 'al.performed_by', '=', 'u.id')
            ->select(
                DB::raw("CONCAT('a', al.id) as log_id"),
                'al.created_at as ts',
                'al.action',
                'al.module',
                DB::raw("COALESCE(u.full_name, 'System') as user"),
                'al.description',
                'al.ip_address',
                DB::raw("'audit' as source")
            )
            ->unionAll(
                DB::table('login_logs as ll')
                    ->leftJoin('admin_users as u2', 'll.user_id', '=', 'u2.id')
                    ->select(
                        DB::raw("CONCAT('l', ll.id) as log_id"),
                        'll.login_time as ts',
                        DB::raw("IF(ll.login_status='success','Login','Failed Login') as action"),
                        DB::raw("'System' as module"),
                        DB::raw("COALESCE(u2.full_name, ll.username) as user"),
                        DB::raw("CONCAT(IF(ll.login_status='success','Successful','Failed'),' login from IP ', ll.ip_address) as description"),
                        'll.ip_address',
                        DB::raw("'login' as source")
                    )
            );

        $applyTypeFilter = function ($q) use ($type) {
            if ($type === 'actions') {
                $q->where('source', 'audit');
            } elseif ($type === 'logins') {
                $q->where('source', 'login');
            } elseif ($type === 'failed') {
                $q->where('source', 'login')->where('action', 'Failed Login');
            }
            return $q;
        };

        $total_logs = $applyTypeFilter(
            DB::table(DB::raw("({$base->toSql()}) as combined"))->mergeBindings($base)
        )->count();

        $total_pages  = max(1, (int)ceil($total_logs / $per_page));
        $current_page = min($current_page, $total_pages);
        $offset       = ($current_page - 1) * $per_page;

        $logs = $applyTypeFilter(
            DB::table(DB::raw("({$base->toSql()}) as combined"))->mergeBindings($base)
        )
            ->orderBy('ts', 'desc')
            ->offset($offset)
            ->limit($per_page)
            ->get();

        $totalLogs    = $total_logs;
        $loginLogs    = LoginLog::count();
        $actionLogs   = AuditLog::count();
        $failedLogins = LoginLog::where('login_status', 'failed')->count();
        $modules      = AuditLog::distinct()->orderBy('module')->pluck('module');

        return view('admin.audit', compact(
            'logs', 'pending_reg_count', 'total_logs', 'total_pages',
            'current_page', 'per_page', 'offset', 'totalLogs',
            'loginLogs', 'actionLogs', 'failedLogins', 'modules', 'type'
        ));
    }

    public function destroy(Request $request)
    {
        $ids    = $request->ids;
        $source = $request->input('source', 'all');

        if ($ids === 'all') {
            if (in_array($source, ['login', 'all'])) LoginLog::truncate();
            if (in_array($source, ['audit', 'all'])) AuditLog::truncate();
            return response()->json(['success' => true, 'message' => 'All audit logs deleted.']);
        }

        $auditIds = [];
        $loginIds = [];
        foreach (explode(',', $ids) as $raw) {
            $raw = trim($raw);
            if ($raw === '') continue;
            if ($raw[0] === 'a') $auditIds[] = (int)substr($raw, 1);
            elseif ($raw[0] === 'l') $loginIds[] = (int)substr($raw, 1);
        }

        $deleted = 0;
        if (!empty($auditIds)) $deleted += AuditLog::whereIn('id', $auditIds)->delete();
        if (!empty($loginIds)) $deleted += LoginLog::whereIn('id', $loginIds)->delete();

        return $deleted > 0
            ? response()->json(['success' => true, 'message' => "$deleted log(s) deleted."])
            : response()->json(['success' => false, 'message' => 'No valid IDs provided.']);
    }

    public function export()
    {
        $rows = DB::table('audit_logs as al')
            ->leftJoin('admin_users as u', 'al.performed_by', '=', 'u.id')
            ->select('al.created_at as ts', 'al.action', 'al.module',
                DB::raw("COALESCE(u.full_name,'System') as user"),
                'al.description', 'al.ip_address')
            ->unionAll(
                DB::table('login_logs as ll')
                    ->leftJoin('admin_users as u2', 'll.user_id', '=', 'u2.id')
                    ->select('ll.login_time as ts',
                        DB::raw("IF(ll.login_status='success','Login','Failed Login') as action"),
                        DB::raw("'System' as module"),
                        DB::raw("COALESCE(u2.full_name,ll.username) as user"),
                        DB::raw("CONCAT(IF(ll.login_status='success','Successful','Failed'),' login from IP ',ll.ip_address) as description"),
                        'll.ip_address')
            )
            ->orderBy('ts', 'desc')
            ->get();

        $filename  = 'audit_trail_' . now()->format('Y-m-d') . '.csv';
        $adminName = Session::get('admin_name', 'Admin'); // ← now works

        $headers = [
            'Content-Type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
            'Cache-Control'       => 'no-cache, no-store, must-revalidate',
        ];

        $callback = function() use ($rows, $adminName) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Audit Trail Export']);
            fputcsv($out, ['Generated: ' . now()->format('Y-m-d H:i:s') . ' by ' . $adminName]);
            fputcsv($out, ['Total records: ' . count($rows)]);
            fputcsv($out, []);
            fputcsv($out, ['Timestamp', 'Action', 'Module', 'User', 'Description', 'IP Address']);
            foreach ($rows as $row) {
                fputcsv($out, [$row->ts, $row->action, $row->module, $row->user, $row->description, $row->ip_address ?? '—']);
            }
            fputcsv($out, []);
            fputcsv($out, ['End of report']);
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }
}