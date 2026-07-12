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

        // FIX: this used to only look at the last Contribution row
        // (Contribution::orderBy('id','desc')->value('receipt_no')), which
        // had no idea a farmer registration (admin, collector, or public
        // self-registration) might already have claimed that same C00X
        // number, and would reissue an already-used number once the last
        // contribution got deleted. Now pulls from the same persistent,
        // non-reusable sequence used everywhere else in the app.
        $next_receipt = \App\Helpers\ReceiptHelper::peekNext();
        $next_invoice = \App\Helpers\InvoiceHelper::peekNext();

        $seasons = ['Wet Season', 'Dry Season'];
        return view('collector.record', compact(
            'farmers',
            'pending_count',
            'overdue_count',
            'today_count',
            'today_amount',
            'next_receipt',
            'next_invoice',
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
            'invoice_no'        => $request->invoice_no,
            'farmer_id'         => $request->farmer_id,
            'contribution_date' => $request->contribution_date,
            'amount'            => $request->amount,
            'status'            => $request->status,
            'payment_method'    => $request->payment_method ?: null,
            'cropping_season'   => $request->cropping_season ?: null,
            'remarks'           => $request->remarks ?: null,
        ]);

        // FIX: retire the number the moment it's actually used, so the
        // floor advances and this same C00X can never be handed out again
        // — matching how farmer registration already retires its receipt.
        \App\Helpers\ReceiptHelper::retire($request->receipt_no);
        \App\Helpers\InvoiceHelper::retire($request->invoice_no);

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