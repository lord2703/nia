<?php
namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Helpers\DateHelper;
use App\Helpers\AuditHelper;
use App\Helpers\InvoiceHelper;
use App\Helpers\ReceiptHelper;
use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class RecordController extends Controller
{
    public function index()
    {
        $farmers       = Farmer::where('status', 'Active')->orderBy('name')->get(['farmer_id', 'name']);
        $pending_count = Contribution::where('status', 'Pending')->count();
        $overdue_count = Contribution::where('status', 'Overdue')->count();

        $today_count  = Contribution::notVoided()->whereBetween('created_at', DateHelper::todayRange())->count();
        $today_amount = Contribution::whereBetween('created_at', DateHelper::todayRange())->where('status', 'Paid')->sum('amount');

        // Same persistent sequences used by admin Contributions and farmer registration.
        $next_receipt = ReceiptHelper::peekNext();
        $next_invoice = InvoiceHelper::peekNext();

        // Uploaded on the admin Settings page; shown when GCash is picked as the payment method.
        $gcash_qr_image = SystemSetting::get('gcash_qr_image');

        return view('collector.record', compact(
            'farmers', 'pending_count', 'overdue_count', 'today_count', 'today_amount',
            'next_receipt', 'next_invoice', 'gcash_qr_image'
        ));
    }

    // farmers.total_paid and the Payment Received email are handled by App\Observers\ContributionObserver.
    public function store(Request $request)
    {
        $data = $request->validate([
            'receipt_no'        => ['required', 'string', 'max:20', 'unique:contributions,receipt_no'],
            'invoice_no'        => ['nullable', 'string', 'max:20', 'unique:contributions,invoice_no'],
            'farmer_id'         => ['required', 'exists:farmers,farmer_id'],
            'contribution_date' => ['required', 'date'],
            'amount'            => ['required', 'numeric', 'min:1', 'max:99999999.99'],
            'status'            => ['required', 'in:Paid,Pending,Overdue'],
            'payment_method'    => ['nullable', 'in:Cash,GCash'],
            'cropping_season'   => ['nullable', 'string', 'max:50'],
            'remarks'           => ['nullable', 'string'],
        ], ['farmer_id.required' => 'Please select a farmer from the list.']);

        $contribution = Contribution::create($data + ['recorded_by' => Session::get('admin_id')]);

        ReceiptHelper::retire($contribution->receipt_no);
        InvoiceHelper::retire($contribution->invoice_no);

        AuditHelper::log('Add Contribution', 'Contributions',
            "Recorded payment receipt {$contribution->receipt_no} for farmer {$contribution->farmer_id}, "
                . "amount ₱{$contribution->amount}, status {$contribution->status}",
            Session::get('admin_id'));

        return redirect()->route('collector.record.index', [
            'msg'           => 'success',
            'saved_receipt' => $contribution->receipt_no,
        ]);
    }
}
