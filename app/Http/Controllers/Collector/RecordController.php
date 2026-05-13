<?php
namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Models\Contribution;
use App\Models\Farmer;
use Illuminate\Http\Request;

class RecordController extends Controller
{
    public function index()
    {
        $farmers       = Farmer::where('status', 'Active')->orderBy('name')->get();
        $pending_count = Contribution::where('status', 'Pending')->count();
        $overdue_count = Contribution::where('status', 'Overdue')->count();

        $today_count  = Contribution::whereDate('created_at', today())->count();
        $today_amount = Contribution::whereDate('created_at', today())->where('status', 'Paid')->sum('amount');

        $last    = Contribution::orderBy('id', 'desc')->value('receipt_no');
        $next_num = 1;
        if ($last && preg_match('/C(\d+)/', $last, $m)) $next_num = (int)$m[1] + 1;
        $next_receipt = 'C' . str_pad($next_num, 3, '0', STR_PAD_LEFT);

        $seasons = ['Wet Season', 'Dry Season'];
        return view('collector.record', compact(
            'farmers',
            'pending_count',
            'overdue_count',
            'today_count',
            'today_amount',
            'next_receipt',
            'seasons'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'receipt_no'        => 'required|unique:contributions,receipt_no',
            'farmer_id'         => 'required',
            'contribution_date' => 'required|date',
            'amount'            => 'required|numeric|min:1',
            'status'            => 'required|in:Paid,Pending,Overdue',
        ]);

        Contribution::create([
            'receipt_no'        => $request->receipt_no,
            'farmer_id'         => $request->farmer_id,
            'contribution_date' => $request->contribution_date,
            'amount'            => $request->amount,
            'status'            => $request->status,
            'payment_method'    => $request->payment_method ?: null,
            'cropping_season'   => $request->cropping_season ?: null,
            'remarks'           => $request->remarks ?: null,
        ]);

        if ($request->status === 'Paid') {
            Farmer::where('farmer_id', $request->farmer_id)
                  ->increment('total_paid', $request->amount);
        }

        return redirect()->route('collector.record.index', [
            'msg'           => 'success',
            'saved_receipt' => $request->receipt_no,
        ]);
    }
}