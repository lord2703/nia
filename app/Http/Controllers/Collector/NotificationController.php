<?php
namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

// JSON endpoints polled by public/js/shared/notification.js for the collector topbar bell.
class NotificationController extends Controller
{
    public function get()
    {
        $userId = Session::get('admin_id');

        // Backfills approve/reject alerts for this collector's reviewed registrations
        // (the admin side normally creates them in Admin\FarmerController).
        $updates = DB::table('pending_registrations as pr')
            ->where('pr.submitted_by', $userId)
            ->whereIn('pr.review_status', ['approved', 'rejected'])
            ->whereNotExists(function ($q) use ($userId) {
                $q->from('notifications as n')
                  ->whereColumn('n.ref_id', 'pr.id')
                  ->whereIn('n.type', ['approved', 'rejected'])
                  ->where('n.for_role', 'collector')
                  ->where('n.for_user_id', $userId);
            })
            ->select('pr.id', 'pr.farmer_id', 'pr.name', 'pr.review_status', 'pr.review_note')
            ->get();

        foreach ($updates as $reg) {
            $isApproved = $reg->review_status === 'approved';
            $message = $isApproved
                ? "Your registration for {$reg->name} ({$reg->farmer_id}) has been APPROVED by admin."
                : "Your registration for {$reg->name} ({$reg->farmer_id}) was REJECTED. Reason: " . ($reg->review_note ?: 'No reason provided.');

            Notification::firstOrCreate(
                ['ref_id' => $reg->id, 'type' => $reg->review_status, 'for_role' => 'collector', 'for_user_id' => $userId],
                [
                    'title'      => $isApproved ? 'Registration Approved' : 'Registration Rejected',
                    'message'    => $message,
                    'link'       => 'collector/farmers?tab=submissions',
                    'is_read'    => 0,
                    'created_at' => now(),
                ]
            );
        }

        $notifications = $this->forCollector($userId)
            ->orderBy('created_at', 'desc')
            ->limit(15)
            ->get();

        $unread = $this->forCollector($userId)->where('is_read', 0)->count();

        // Polled every 10 seconds; no-store keeps browsers and proxies from serving an old count.
        return response()->json(['success' => true, 'notifications' => $notifications, 'unread_count' => $unread])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    // With ids: just those (a notification was clicked). Without: all of them ("Mark all read").
    public function markRead(Request $request)
    {
        $query = $this->forCollector(Session::get('admin_id'))->where('is_read', 0);

        if ($request->has('ids')) {
            $query->whereIn('id', $this->idList($request->input('ids')));
        }

        $query->update(['is_read' => 1]);

        return response()->json(['success' => true]);
    }

    public function destroy(Request $request)
    {
        $query = $this->forCollector(Session::get('admin_id'));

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

    // Broadcasts to all collectors plus notifications addressed to this collector.
    private function forCollector($userId)
    {
        return Notification::where(function ($q) use ($userId) {
            $q->where(function ($q2) {
                $q2->where('for_role', 'collector')->whereNull('for_user_id');
            })->orWhere('for_user_id', $userId);
        });
    }
}
