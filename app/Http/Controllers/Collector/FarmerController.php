<?php
namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Models\Farmer;
use App\Models\Contribution;
use App\Models\PendingRegistration;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class FarmerController extends Controller
{
    public function index(Request $request)
    {
        $collectorId = Session::get('admin_id');

        $filter_status = $request->get('status','');
        $filter_area   = $request->get('area','');
        $filter_crop   = $request->get('crop','');
        $search        = trim($request->get('search',''));

        $query = Farmer::query();
        if ($filter_status) $query->where('status',$filter_status);
        if ($filter_area)   $query->where('irrigation_area',$filter_area);
        if ($filter_crop)   $query->where('crop_type',$filter_crop);
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('name','like',"%$search%")
                  ->orWhere('farmer_id','like',"%$search%")
                  ->orWhere('contact','like',"%$search%");
            });
        }

        $per_page    = 12;
        $page        = max(1,(int)$request->get('page',1));
        $total_rows  = $query->count();
        $total_pages = max(1,ceil($total_rows/$per_page));
        $offset      = ($page-1)*$per_page;
        $farmers     = $query->orderBy('farmer_id')->offset($offset)->limit($per_page)->get();

        $areas         = Farmer::whereNotNull('irrigation_area')->distinct()->pluck('irrigation_area');
        $pending_count = Contribution::where('status','Pending')->count();
        $overdue_count = Contribution::where('status','Overdue')->count();
        $total_active  = Farmer::where('status','Active')->count();
        $total_inactive= Farmer::where('status','Inactive')->count();
        $total_farmers = Farmer::count();
        $my_pending    = PendingRegistration::where('submitted_by',$collectorId)->where('review_status','pending')->count();

        $last_farmer  = Farmer::orderBy('id','desc')->value('farmer_id');
        $last_pending = PendingRegistration::orderBy('id','desc')->value('farmer_id');
        $nums = [1];
        if ($last_farmer  && preg_match('/F(\d+)/',$last_farmer,$m))  $nums[] = (int)$m[1]+1;
        if ($last_pending && preg_match('/F(\d+)/',$last_pending,$m)) $nums[] = (int)$m[1]+1;
        $next_farmer_id = 'F'.str_pad(max($nums),3,'0',STR_PAD_LEFT);

        $submissions = PendingRegistration::where('submitted_by',$collectorId)
            ->orderBy('submitted_at','desc')->limit(10)->get();

        return view('collector.farmers', compact(
            'farmers','areas','pending_count','overdue_count','total_active',
            'total_inactive','total_farmers','my_pending','next_farmer_id',
            'submissions','filter_status','filter_area','filter_crop','search',
            'page','total_rows','total_pages','per_page','offset'
        ));
    }

    public function store(Request $request)
    {
        $collectorId = Session::get('admin_id');
        $adminName   = Session::get('admin_name','Collector');
        $d           = $request->all();

        $pdo = PendingRegistration::create([
            'farmer_id'           => $d['farmer_id'],
            'name'                => $d['name'],
            'irrigation_area'     => $d['irrigation_area'],
            'contact'             => $d['contact'],
            'email'               => $d['email'] ?: null,
            'date_of_birth'       => $d['date_of_birth'] ?: null,
            'address'             => $d['address'] ?: null,
            'farm_size'           => $d['farm_size'] ?: null,
            'crop_type'           => $d['crop_type'] ?: null,
            'notes'               => $d['notes'] ?: null,
            'civil_status'        => $d['civil_status'] ?: null,
            'occupation'          => $d['occupation'] ?: null,
            'education'           => $d['education'] ?: null,
            'spouse_name'         => $d['spouse_name'] ?: null,
            'num_children'        => $d['num_children'] ?: null,
            'birthplace'          => $d['birthplace'] ?: null,
            'tenurial_status'     => $d['tenurial_status'] ?: null,
            'position_in_ia'      => $d['position_in_ia'] ?: null,
            'owner_name'          => $d['owner_name'] ?: null,
            'owner_address'       => $d['owner_address'] ?: null,
            'membership_fee_paid' => $d['membership_fee_paid'] ?: null,
            'receipt_no'          => $d['receipt_no'] ?: null,
            'date_of_payment'     => $d['date_of_payment'] ?: null,
            'status'              => $d['status'] ?? 'Active',
            'submitted_by'        => $collectorId,
            'submitted_at'        => now(),
            'review_status'       => 'pending',
        ]);

        Notification::create([
            'type'        => 'new_registration',
            'title'       => 'New Farmer Registration Pending',
            'message'     => "Collector $adminName submitted a new farmer registration for {$d['name']} ({$d['farmer_id']}). Please review.",
            'link'        => 'admin/farmers?tab=pending',
            'for_role'    => 'admin',
            'for_user_id' => null,
            'ref_id'      => $pdo->id,
            'created_at'  => now(),
        ]);

        return redirect()->route('collector.farmers.index', ['msg' => 'submitted']);
    }

    public function deletePending(Request $request)
    {
        $collectorId = Session::get('admin_id');
        PendingRegistration::where('id',$request->pending_id)
            ->where('submitted_by',$collectorId)
            ->where('review_status','pending')
            ->delete();
        return redirect()->route('collector.farmers.index', ['msg' => 'pending_deleted']);
    }

    public function updateStatus(Request $request)
    {
        if (in_array($request->status,['Active','Inactive'])) {
            Farmer::where('farmer_id',$request->farmer_id)->update(['status'=>$request->status]);
        }
        return redirect()->route('collector.farmers.index', ['msg' => 'updated']);
    }

    public function destroy(Request $request)
    {
        Farmer::where('farmer_id',$request->farmer_id)->delete();
        return redirect()->route('collector.farmers.index', ['msg' => 'deleted']);
    }
}
