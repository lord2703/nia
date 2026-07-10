<?php
namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function get()
    {
        $userId = Session::get('admin_id');
        $grace  = max(1,(int)SystemSetting::get('grace_period',30));

        $updates = DB::table('pending_registrations as pr')
            ->where('pr.submitted_by',$userId)
            ->whereIn('pr.review_status',['approved','rejected'])
            ->whereNotExists(function($q) use ($userId) {
                $q->from('notifications as n')
                  ->whereColumn('n.ref_id','pr.id')
                  ->whereIn('n.type',['approved','rejected'])
                  ->where('n.for_role','collector')
                  ->where('n.for_user_id',$userId);
            })->select('pr.id','pr.farmer_id','pr.name','pr.review_status','pr.review_note')->get();

        foreach ($updates as $reg) {
            $isApproved = $reg->review_status === 'approved';
            $msg = $isApproved
                ? "Your registration for {$reg->name} ({$reg->farmer_id}) has been APPROVED by admin."
                : "Your registration for {$reg->name} ({$reg->farmer_id}) was REJECTED. Reason: ".($reg->review_note?:'No reason provided.');

            Notification::firstOrCreate(
                ['ref_id'=>$reg->id,'type'=>$reg->review_status,'for_role'=>'collector','for_user_id'=>$userId],
                ['title'=>$isApproved?'Registration Approved':'Registration Rejected','message'=>$msg,
                 'link'=>'collector/farmers?tab=submissions','is_read'=>0,'created_at'=>now()]
            );
        }

        $notifications = Notification::where(function($q) use ($userId) {
            $q->where(function($q2) { $q2->where('for_role','collector')->whereNull('for_user_id'); })
              ->orWhere('for_user_id',$userId);
        })->orderBy('created_at','desc')->limit(15)->get();

        $unread = Notification::where(function($q) use ($userId) {
            $q->where(function($q2) { $q2->where('for_role','collector')->whereNull('for_user_id'); })
              ->orWhere('for_user_id',$userId);
        })->where('is_read',0)->count();

        return response()->json(['success'=>true,'notifications'=>$notifications,'unread_count'=>$unread]);
    }

    public function markRead()
    {
        $userId = Session::get('admin_id');
        Notification::where(function($q) use ($userId) {
            $q->where(function($q2) { $q2->where('for_role','collector')->whereNull('for_user_id'); })
              ->orWhere('for_user_id',$userId);
        })->where('is_read',0)->update(['is_read'=>1]);
        return response()->json(['success'=>true]);
    }

    public function destroy(Request $request)
    {
        $userId = Session::get('admin_id');

        if ($request->input('ids') === 'all') {
            $deleted = Notification::where(function ($q) use ($userId) {
                $q->where(function ($q2) { $q2->where('for_role', 'collector')->whereNull('for_user_id'); })
                  ->orWhere('for_user_id', $userId);
            })->delete();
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
            ->where(function ($q) use ($userId) {
                $q->where(function ($q2) { $q2->where('for_role', 'collector')->whereNull('for_user_id'); })
                  ->orWhere('for_user_id', $userId);
            })
            ->delete();

        return response()->json([
            'success' => $deleted > 0,
            'message' => $deleted > 0 ? "$deleted notification(s) deleted." : 'Nothing deleted.',
        ]);
    }
}