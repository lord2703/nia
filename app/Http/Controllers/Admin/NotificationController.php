<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Contribution;
use App\Models\PendingRegistration;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function get()
    {
        $grace = max(1, (int)SystemSetting::get('grace_period', 30));

        // basta pending registration ahh
        $unnotified_regs = DB::table('pending_registrations as pr')
            ->leftJoin('admin_users as au', 'pr.submitted_by', '=', 'au.id')
            ->where('pr.review_status', 'pending')
            ->whereNotExists(function($q) {
                $q->from('notifications as n')
                  ->whereColumn('n.ref_id', 'pr.id')
                  ->where('n.for_role', 'admin')
                  ->where('n.type', 'new_registration');
            })
            ->select('pr.id', 'pr.farmer_id', 'pr.name',
                DB::raw("COALESCE(au.full_name,'Collector') as collector_name"))
            ->get();

        foreach ($unnotified_regs as $reg) {
            $this->insertIfNotExists('new_registration', 'New Farmer Registration Pending',
                "{$reg->collector_name} submitted a new farmer registration for {$reg->name} ({$reg->farmer_id}). Please review.",
                'admin/farmers?tab=pending', 'admin', null, $reg->id);
        }

        // overdue contributions
        $unnotified_overdue = DB::table('contributions as c')
            ->leftJoin('farmers as f', 'c.farmer_id', '=', 'f.farmer_id')
            ->where('c.status', 'Overdue')
            ->whereNotExists(function($q) {
                $q->from('notifications as n')
                  ->whereColumn('n.ref_id', 'c.id')
                  ->where('n.type', 'overdue_contribution')
                  ->where('n.for_role', 'admin');
            })
            ->select('c.id', 'c.receipt_no', 'c.farmer_id', 'c.amount',
                DB::raw("COALESCE(f.name, c.farmer_id) as farmer_name"))
            ->get();

        foreach ($unnotified_overdue as $contrib) {
            $amt = number_format($contrib->amount, 2);
            $this->insertIfNotExists('overdue_contribution', 'Overdue Contribution Alert',
                "Farmer {$contrib->farmer_name} ({$contrib->farmer_id}) has an overdue contribution — Receipt {$contrib->receipt_no}, Amount ₱{$amt}.",
                'admin/contributions?filter=Overdue', 'admin', null, $contrib->id);
        }

        // nag overdue dun
        $unnotified_pending = DB::table('contributions as c')
            ->leftJoin('farmers as f', 'c.farmer_id', '=', 'f.farmer_id')
            ->where('c.status', 'Pending')
            ->whereRaw("c.contribution_date < DATE_SUB(CURDATE(), INTERVAL ? DAY)", [$grace])
            ->whereNotExists(function($q) {
                $q->from('notifications as n')
                  ->whereColumn('n.ref_id', 'c.id')
                  ->where('n.type', 'pending_overdue_contribution')
                  ->where('n.for_role', 'admin');
            })
            ->select('c.id', 'c.receipt_no', 'c.farmer_id', 'c.amount', 'c.contribution_date',
                DB::raw("COALESCE(f.name, c.farmer_id) as farmer_name"))
            ->get();

        foreach ($unnotified_pending as $contrib) {
            $amt = number_format($contrib->amount, 2);
            $this->insertIfNotExists('pending_overdue_contribution', 'Unpaid Contribution Past Grace Period',
                "Farmer {$contrib->farmer_name} ({$contrib->farmer_id}) has an unpaid contribution past the {$grace}-day grace period — Receipt {$contrib->receipt_no}, Due: {$contrib->contribution_date}, Amount ₱{$amt}.",
                'admin/contributions?filter=Pending', 'admin', null, $contrib->id);
        }

        // abaw na resolve ang bayad
        $resolved = DB::table('notifications as n')
            ->join('contributions as c', 'n.ref_id', '=', 'c.id')
            ->whereIn('n.type', ['overdue_contribution', 'pending_overdue_contribution'])
            ->where('n.for_role', 'admin')
            ->where('c.status', 'Paid')
            ->pluck('n.id');

        if ($resolved->isNotEmpty()) {
            Notification::whereIn('id', $resolved)->delete();
        }

        $notifications = Notification::whereIn('for_role', ['admin', 'all'])
            ->orderBy('created_at', 'desc')
            ->limit(15)
            ->get();

        $unread = Notification::whereIn('for_role', ['admin', 'all'])
            ->where('is_read', 0)->count();

        return response()->json(['success' => true, 'notifications' => $notifications, 'unread_count' => $unread]);
    }

    public function markRead()
    {
        Notification::whereIn('for_role', ['admin', 'all'])->where('is_read', 0)->update(['is_read' => 1]);
        return response()->json(['success' => true]);
    }

    public function destroy(Request $request)
    {
        if ($request->input('ids') === 'all') {
            $deleted = Notification::whereIn('for_role', ['admin', 'all'])->delete();
            return response()->json([
                'success' => true,
                'message' => "$deleted notification(s) deleted.",
            ]);
        }

        $ids = array_filter(explode(',', $request->input('ids', '')));
        if (empty($ids)) {
            return response()->json(['success' => false, 'message' => 'No notifications selected.']);
        }

        $deleted = Notification::whereIn('id', $ids)
            ->whereIn('for_role', ['admin', 'all'])
            ->delete();

        return response()->json([
            'success' => $deleted > 0,
            'message' => $deleted > 0 ? "$deleted notification(s) deleted." : 'Nothing deleted.',
        ]);
    }

    private function insertIfNotExists(string $type, string $title, string $message, string $link, string $role, ?int $userId, int $refId): void
    {
        $exists = Notification::where('ref_id', $refId)
            ->where('type', $type)
            ->where('for_role', $role)
            ->when($userId !== null, fn($q) => $q->where('for_user_id', $userId))
            ->when($userId === null, fn($q) => $q->whereNull('for_user_id'))
            ->exists();

        if (!$exists) {
            Notification::create([
                'type'        => $type,
                'title'       => $title,
                'message'     => $message,
                'link'        => $link,
                'for_role'    => $role,
                'for_user_id' => $userId,
                'ref_id'      => $refId,
                'is_read'     => 0,
                'created_at'  => now(),
            ]);
        }
    }
}