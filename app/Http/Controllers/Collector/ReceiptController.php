<?php
namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Models\Contribution;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReceiptController extends Controller
{
    public function index(Request $request)
    {
        $filter_status = $request->input('status','');
        $filter_season = $request->input('season','');
        $filter_method = $request->input('method','');
        $filter_from   = $request->input('from','');
        $filter_to     = $request->input('to','');
        $search        = trim($request->input('search',''));

        $query = DB::table('contributions as c')
            ->leftJoin('farmers as f','c.farmer_id','=','f.farmer_id')
            ->select('c.*','f.name as farmer_name','f.irrigation_area','f.contact as farmer_contact');

        if ($filter_status) $query->where('c.status',$filter_status);
        if ($filter_season) $query->where('c.cropping_season',$filter_season);
        if ($filter_method) $query->where('c.payment_method',$filter_method);
        if ($filter_from)   $query->where('c.contribution_date','>=',$filter_from);
        if ($filter_to)     $query->where('c.contribution_date','<=',$filter_to);
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('c.receipt_no','like',"%$search%")
                  ->orWhere('f.name','like',"%$search%")
                  ->orWhere('c.farmer_id','like',"%$search%");
            });
        }

        $per_page     = 15;
        $total        = $query->count();
        $current_page = max(1,(int)$request->input('page',1));
        $total_pages  = max(1,(int)ceil($total/$per_page));
        $current_page = min($current_page,$total_pages);
        $offset       = ($current_page-1)*$per_page;

        $receipts = $query->orderBy('c.created_at','desc')
            ->offset($offset)->limit($per_page)->get();

        $total_receipts = Contribution::count();
        $paid_receipts  = Contribution::where('status','Paid')->count();
        $total_amount   = Contribution::where('status','Paid')->sum('amount');
        $overdue_count  = Contribution::where('status','Overdue')->count();
        $pending_count  = Contribution::where('status','Pending')->count();

        $seasons = Contribution::whereNotNull('cropping_season')
            ->where('cropping_season','!=','')
            ->distinct()->orderBy('cropping_season','desc')
            ->pluck('cropping_season');

        return view('collector.receipts', compact(
            'receipts','total_receipts','paid_receipts','total_amount',
            'overdue_count','pending_count','seasons','filter_status',
            'filter_season','filter_method','filter_from','filter_to',
            'search','total','current_page','total_pages','per_page','offset'
        ));
    }
}