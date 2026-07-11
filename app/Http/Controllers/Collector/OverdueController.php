<?php
namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Models\Contribution;
use App\Models\Farmer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OverdueController extends Controller
{
    public function index(Request $request)
    {
        $filter_area = $request->input('area','');
        $filter_from = $request->input('from','');
        $filter_to   = $request->input('to','');
        $search      = trim($request->input('search',''));

        $query = DB::table('contributions as c')
            ->leftJoin('farmers as f','c.farmer_id','=','f.farmer_id')
            ->select('c.*','f.name as farmer_name','f.contact as farmer_contact','f.irrigation_area')
            ->where('c.status','Overdue');

        if ($filter_area) $query->where('f.irrigation_area',$filter_area);
        if ($filter_from) $query->where('c.contribution_date','>=',$filter_from);
        if ($filter_to)   $query->where('c.contribution_date','<=',$filter_to);
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('c.receipt_no','like',"%$search%")
                  ->orWhere('f.name','like',"%$search%")
                  ->orWhere('c.farmer_id','like',"%$search%");
            });
        }

        $overdue_list = $query->orderBy('c.contribution_date','asc')->get();

        $total_overdue_amount  = Contribution::where('status','Overdue')->sum('amount');
        $total_overdue_records = Contribution::where('status','Overdue')->count();
        $total_farmers_overdue = Contribution::where('status','Overdue')->distinct('farmer_id')->count('farmer_id');
        $highest_overdue       = Contribution::where('status','Overdue')->max('amount') ?? 0;
        $pending_count         = Contribution::where('status','Pending')->count();
        $overdue_count         = Contribution::where('status','Overdue')->count();

        $areas = DB::table('contributions as c')
            ->leftJoin('farmers as f','c.farmer_id','=','f.farmer_id')
            ->where('c.status','Overdue')->whereNotNull('f.irrigation_area')
            ->distinct()->pluck('f.irrigation_area');

        return view('collector.overdue', compact(
            'overdue_list','total_overdue_amount','total_overdue_records',
            'total_farmers_overdue','highest_overdue','pending_count','overdue_count',
            'areas','filter_area','filter_from','filter_to','search'
        ));
    }

    public function markPaid(Request $request)
    {
        $id        = (int)$request->id;
        $method    = trim($request->payment_method ?? '');
        $farmerId  = trim($request->farmer_id ?? '');
        $amount    = (float)$request->amount;

        $contrib   = Contribution::find($id);
        $paidReceipt = $contrib ? $contrib->receipt_no : '';

        // FIX: this used to run Contribution::where('id',$id)->update([...])
        // right after fetching $contrib — a separate query-builder call
        // that completely ignored the model instance already retrieved
        // above. That matters because Eloquent's query-builder ->update()
        // does NOT fire model events (saving/saved/updating/updated) the
        // way calling ->update() on an actual model instance does — so the
        // ContributionObserver (which sends the Payment Received email)
        // was silently never triggered by this button. Now updates
        // $contrib directly, which fires events correctly.
        if ($contrib) {
            $contrib->update([
                'status'         => 'Paid',
                'payment_method' => $method ?: null,
            ]);
        }

        if ($farmerId && $amount > 0) {
            Farmer::where('farmer_id',$farmerId)->increment('total_paid',$amount);
        }

        return redirect()->route('collector.overdue.index', [
            'msg'          => 'paid',
            'paid_receipt' => $paidReceipt,
        ]);
    }

    public function markPending(Request $request)
    {
        // FIX: same query-builder-vs-model-instance issue as markPaid()
        // above — fetching first, then updating the instance, so this
        // status change also correctly fires Eloquent model events.
        $contrib = Contribution::find((int)$request->id);
        if ($contrib) {
            $contrib->update(['status' => 'Pending']);
        }
        return redirect()->route('collector.overdue.index', ['msg' => 'pending']);
    }

    public function destroy(Request $request)
    {
        Contribution::where('id',(int)$request->id)->where('status','Overdue')->delete();
        return redirect()->route('collector.overdue.index', ['msg' => 'deleted']);
    }
}