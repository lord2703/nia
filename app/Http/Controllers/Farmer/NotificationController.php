<?php
namespace App\Http\Controllers\Farmer;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Contribution;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class NotificationController extends Controller
{
    public function index()
    {
        $farmerId     = Session::get('farmer_id');
        $userId       = Session::get('farmer_user_id');
        $farmerName   = Session::get('farmer_name');

        $todayCount = Notification::where('for_user_id',$userId)
            ->whereDate('created_at',today())
            ->whereIn('type',['overdue_reminder','pending_reminder'])->count();

        if ($todayCount === 0) {
            $overdueCount = Contribution::where('farmer_id',$farmerId)->where('status','Overdue')->count();
            $pendingCount = Contribution::where('farmer_id',$farmerId)->where('status','Pending')->count();

            if ($overdueCount > 0) {
                Notification::create([
                    'type'        => 'overdue_reminder',
                    'title'       => '⚠ Overdue Contribution Alert',
                    'message'     => "You have $overdueCount overdue contribution(s). Please contact your NIA collector immediately.",
                    'link'        => '/farmer/contributions?status=Overdue',
                    'for_role'    => 'farmer',
                    'for_user_id' => $userId,
                    'ref_id'      => null,
                    'created_at'  => now(),
                ]);
            }
            if ($pendingCount > 0) {
                Notification::create([
                    'type'        => 'pending_reminder',
                    'title'       => '⏳ Pending Payment Reminder',
                    'message'     => "You have $pendingCount pending contribution(s). Please settle before the due date.",
                    'link'        => '/farmer/contributions?status=Pending',
                    'for_role'    => 'farmer',
                    'for_user_id' => $userId,
                    'ref_id'      => null,
                    'created_at'  => now(),
                ]);
            }
        }

        $notifs = Notification::where(function($q) use ($userId) {
            $q->where(function($q2) { $q2->where('for_role','farmer')->whereNull('for_user_id'); })
              ->orWhere('for_user_id',$userId);
        })->orderBy('created_at','desc')->limit(50)->get();

        $unread_count = $notifs->where('is_read',0)->count();

        Notification::where(function($q) use ($userId) {
            $q->where(function($q2) { $q2->where('for_role','farmer')->whereNull('for_user_id'); })
              ->orWhere('for_user_id',$userId);
        })->where('is_read',0)->update(['is_read'=>1]);

        $notif_count = 0;
        return view('farmer.notifications', compact('notifs','unread_count','notif_count','farmerName'));
    }

    public function markRead()
    {
        $userId = Session::get('farmer_user_id');
        Notification::where(function($q) use ($userId) {
            $q->where(function($q2) { $q2->where('for_role','farmer')->whereNull('for_user_id'); })
              ->orWhere('for_user_id',$userId);
        })->where('is_read',0)->update(['is_read'=>1]);
        return response()->json(['success'=>true]);
    }
}
