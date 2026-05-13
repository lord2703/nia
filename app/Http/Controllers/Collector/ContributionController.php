<?php

namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Models\Contribution;
use App\Models\Farmer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class ContributionController extends Controller
{
    public function index(Request $request)
    {
        $filter_status = $request->get('status','');
        $filter_season = $request->get('season','');
        $filter_method = $request->get('method','');
        $filter_from   = $request->get('from','');
        $filter_to     = $request->get('to','');
        $search        = trim($request->get('search',''));

        $query = DB::table('contributions as c')
            ->leftJoin('farmers as f','c.farmer_id','=','f.farmer_id')
            ->select('c.*','f.name as farmer_name');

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
        $current_page = max(1,(int)$request->get('page',1));
        $total_pages  = max(1,(int)ceil($total/$per_page));
        $current_page = min($current_page,$total_pages);
        $offset       = ($current_page-1)*$per_page;

        $contributions = $query->orderBy('c.created_at','desc')
            ->offset($offset)->limit($per_page)->get();

        $pending_count = Contribution::where('status','Pending')->count();
        $overdue_count = Contribution::where('status','Overdue')->count();
        $total_paid    = Contribution::where('status','Paid')->sum('amount');
        $total_pending = Contribution::where('status','Pending')->sum('amount');
        $total_overdue = Contribution::where('status','Overdue')->sum('amount');
        $total_records = Contribution::count();

        $seasons = ['Wet Season', 'Dry Season'];

        return view('collector.contributions', compact(
            'contributions','pending_count','overdue_count','total_paid',
            'total_pending','total_overdue','total_records','seasons',
            'filter_status','filter_season','filter_method','filter_from',
            'filter_to','search','total','current_page','total_pages','per_page','offset'
        ));
    }

    public function updateStatus(Request $request)
    {
        $newStatus = $request->status;
        $id        = (int)$request->id;

        if (in_array($newStatus,['Paid','Pending','Overdue']) && $id > 0) {
            $prev = Contribution::find($id);
            if ($prev) {
                $oldStatus = $prev->status;
                $amount    = (float)$prev->amount;
                $farmerId  = $prev->farmer_id;

                $prev->update(['status' => $newStatus]);

                if ($oldStatus !== 'Paid' && $newStatus === 'Paid') {
                    Farmer::where('farmer_id',$farmerId)->increment('total_paid',$amount);
                } elseif ($oldStatus === 'Paid' && $newStatus !== 'Paid') {
                    Farmer::where('farmer_id',$farmerId)->decrement('total_paid',$amount);
                }
            }
        }

        return redirect()->route('collector.contributions.index', ['msg' => 'updated']);
    }

    public function export(Request $request)
    {
        $adminName     = Session::get('admin_name','Collector');
        $filter_status = $request->get('status','');
        $filter_season = $request->get('season','');
        $filter_method = $request->get('method','');
        $filter_from   = $request->get('from','');
        $filter_to     = $request->get('to','');
        $search        = trim($request->get('search',''));

        $query = DB::table('contributions as c')
            ->leftJoin('farmers as f','c.farmer_id','=','f.farmer_id')
            ->select('c.receipt_no','c.farmer_id','f.name as farmer_name',
                'c.contribution_date','c.cropping_season','c.amount','c.status','c.payment_method','c.remarks');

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

        $rows     = $query->orderBy('c.created_at','desc')->get();
        $filename = 'contributions_'.now()->format('Y-m-d').'.csv';
        $headers  = ['Content-Type'=>'text/csv; charset=utf-8','Content-Disposition'=>"attachment; filename=\"$filename\""];

        $callback = function() use ($rows,$adminName) {
            $out = fopen('php://output','w');
            fputs($out,"\xEF\xBB\xBF");
            fputcsv($out,['NIA Portal — Contributions Export']);
            fputcsv($out,['Generated: '.now()->format('Y-m-d H:i:s').' by '.$adminName]);
            fputcsv($out,['Total records: '.count($rows)]);
            fputcsv($out,[]);
            fputcsv($out,['Receipt #','Farmer ID','Farmer Name','Date','Season','Amount (₱)','Status','Method','Remarks']);
            foreach ($rows as $r) {
                fputcsv($out,[$r->receipt_no,$r->farmer_id,$r->farmer_name??$r->farmer_id,
                    $r->contribution_date,$r->cropping_season??'—',number_format($r->amount,2),
                    $r->status,$r->payment_method??'—',$r->remarks??'—']);
            }
            fclose($out);
        };

        return response()->stream($callback,200,$headers);
    }
}