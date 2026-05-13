<?php
namespace App\Http\Controllers\Farmer;

use App\Http\Controllers\Controller;
use App\Models\Contribution;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class ContributionController extends Controller
{
    public function index(Request $request)
    {
        $farmerId     = Session::get('farmer_id');
        $farmerUserId = Session::get('farmer_user_id');
        $filter       = $request->get('status','all');

        $query = Contribution::where('farmer_id',$farmerId)->orderBy('contribution_date','desc')->orderBy('id','desc');
        if (in_array($filter,['Paid','Pending','Overdue'])) $query->where('status',$filter);
        $contribs = $query->get();

        $notif_count = Notification::where(function($q) use ($farmerUserId) {
            $q->where(function($q2) { $q2->where('for_role','farmer')->whereNull('for_user_id'); })
              ->orWhere('for_user_id',$farmerUserId);
        })->where('is_read',0)->count();

        return view('farmer.contributions', compact('contribs','filter','notif_count'));
    }
}
