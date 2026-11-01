<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// JSON endpoints polled by public/js/shared/notification.js for the admin topbar bell.
class NotificationController extends Controller
{
    public function get()
    {
        $grace = max(1, (int) SystemSetting::get('grace_period', 30));

        // Pending registrations that don't have an alert yet (collector submissions;
        // self-registrations get theirs in FarmerRegistrationController::register()).
        $unnotified_regs = DB::table('pending_registrations as pr')
            ->leftJoin('admin_users as au', 'pr.submitted_by', '=', 'au.id')
            ->where('pr.review_status', 'pending')
            ->whereNotExists(function ($q) {
                $q->from('notifications as n')
                  ->whereColumn('n.ref_id', 'pr.id')
                  ->where('n.for_role', 'admin')
                  ->where('n.type', 'new_registration');
            })
            ->select('pr.id', 'pr.farmer_id', 'pr.name',
                DB::raw("COALESCE(au.full_name, 'A farmer') as submitter_name"))
            ->get();

        foreach ($unnotified_regs as $reg) {
            $this->insertIfNotExists('new_registration', 'New Farmer Registration Pending',
                "{$reg->submitter_name} submitted a new farmer registration for {$reg->name} ({$reg->farmer_id}). Please review.",
                'admin/farmers?tab=pending', $reg->id);
        }

        // "Delinquency Alerts" toggle on the Settings page.
        if (SystemSetting::get('delinquency_alerts', '1') === '1') {
            $unnotified_overdue = DB::table('contributions as c')
                ->leftJoin('farmers as f', 'c.farmer_id', '=', 'f.farmer_id')
                ->where('c.status', 'Overdue')
                ->whereNotExists(function ($q) {
                    $q->from('notifications as n')
                      ->whereColumn('n.ref_id', 'c.id')
                      ->where('n.type', 'overdue_contribution')
                      ->where('n.for_role', 'admin');
                })
                ->select('c.id', 'c.receipt_no', 'c.farmer_id', 'c.amount',
                    DB::raw('COALESCE(f.name, c.farmer_id) as farmer_name'))
                ->get();

            foreach ($unnotified_overdue as $contrib) {
                $amt = number_format($contrib->amount, 2);
                $this->insertIfNotExists('overdue_contribution', 'Overdue Contribution Alert',
                    "Farmer {$contrib->farmer_name} ({$contrib->farmer_id}) has an overdue contribution — Receipt {$contrib->receipt_no}, Amount ₱{$amt}.",
                    'admin/contributions?status=Overdue', $contrib->id);
            }

            // Pending contributions older than the Settings grace period.
            $unnotified_pending = DB::table('contributions as c')
                ->leftJoin('farmers as f', 'c.farmer_id', '=', 'f.farmer_id')
                ->where('c.status', 'Pending')
                ->whereRaw('c.contribution_date < DATE_SUB(CURDATE(), INTERVAL ? DAY)', [$grace])
                ->whereNotExists(function ($q) {
                    $q->from('notifications as n')
                      ->whereColumn('n.ref_id', 'c.id')
                      ->where('n.type', 'pending_overdue_contribution')
                      ->where('n.for_role', 'admin');
                })
                ->select('c.id', 'c.receipt_no', 'c.farmer_id', 'c.amount', 'c.contribution_date',
                    DB::raw('COALESCE(f.name, c.farmer_id) as farmer_name'))
                ->get();

            foreach ($unnotified_pending as $contrib) {
                $amt = number_format($contrib->amount, 2);
                $this->insertIfNotExists('pending_overdue_contribution', 'Unpaid Contribution Past Grace Period',
                    "Farmer {$contrib->farmer_name} ({$contrib->farmer_id}) has an unpaid contribution past the {$grace}-day grace period — "
                        . "Receipt {$contrib->receipt_no}, Due: {$contrib->contribution_date}, Amount ₱{$amt}.",
                    'admin/contributions?status=Pending', $contrib->id);
            }
        }

        // Alerts for contributions that have since been paid are removed completely,
        // so a new alert can be raised if the contribution becomes unpaid again.
        $resolved = DB::table('notifications as n')
            ->join('contributions as c', 'n.ref_id', '=', 'c.id')
            ->whereIn('n.type', ['overdue_contribution', 'pending_overdue_contribution'])
            ->where('n.for_role', 'admin')
            ->where('c.status', 'Paid')
            ->pluck('n.id');

        if ($resolved->isNotEmpty()) {
            Notification::withTrashed()->whereIn('id', $resolved)->forceDelete();
        }

        $notifications = Notification::whereIn('for_role', ['admin', 'all'])
            ->orderBy('created_at', 'desc')
            ->limit(15)
            ->get();

        $unread = Notification::whereIn('for_role', ['admin', 'all'])
            ->where('is_read', 0)
            ->count();

        // Polled every 10 seconds; no-store keeps browsers and proxies from serving an old count.
        return response()->json(['success' => true, 'notifications' => $notifications, 'unread_count' => $unread])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    // With ids: just those (a notification was clicked). Without: all of them ("Mark all read").
    public function markRead(Request $request)
    {
        $query = Notification::whereIn('for_role', ['admin', 'all'])->where('is_read', 0);

        if ($request->has('ids')) {
            $query->whereIn('id', $this->idList($request->input('ids')));
        }

        $query->update(['is_read' => 1]);

        return response()->json(['success' => true]);
    }

    public function destroy(Request $request)
    {
        $query = Notification::whereIn('for_role', ['admin', 'all']);

        if ($request->input('ids') !== 'all') {
            $ids = $this->idList($request->input('ids'));
            if (empty($ids)) {
                return response()->json(['success' => false, 'message' => 'No notifications selected.']);
            }
            $query->whereIn('id', $ids);
        }

        $deleted = $query->delete();

        return response()->json([
            'success' => $deleted > 0 || $request->input('ids') === 'all',
            'message' => $deleted > 0 ? "{$deleted} notification(s) deleted." : 'Nothing deleted.',
        ]);
    }

    private function insertIfNotExists(string $type, string $title, string $message, string $link, int $refId): void
    {
        Notification::firstOrCreate(
            ['ref_id' => $refId, 'type' => $type, 'for_role' => 'admin', 'for_user_id' => null],
            ['title' => $title, 'message' => $message, 'link' => $link, 'is_read' => 0, 'created_at' => now()]
        );
    }
}
