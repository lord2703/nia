<?php
namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Helpers\AuditHelper;
use App\Models\Contribution;
use App\Models\IrrigationArea;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class OverdueController extends Controller
{
    public function index(Request $request)
    {
        $filter_area = (string) $request->input('area', '');
        $filter_from = (string) $request->input('from', '');
        $filter_to   = (string) $request->input('to', '');
        $search      = trim((string) $request->input('search', ''));

        $query = DB::table('contributions as c')
            ->leftJoin('farmers as f', 'c.farmer_id', '=', 'f.farmer_id')
            ->select('c.*', 'f.name as farmer_name', 'f.contact as farmer_contact', 'f.irrigation_area')
            ->where('c.status', 'Overdue');

        if ($filter_area) $query->where('f.irrigation_area', $filter_area);
        if ($filter_from) $query->where('c.contribution_date', '>=', $filter_from);
        if ($filter_to)   $query->where('c.contribution_date', '<=', $filter_to);
        if ($search) {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(function ($q) use ($like) {
                $q->where('c.receipt_no', 'like', $like)
                  ->orWhere('f.name', 'like', $like)
                  ->orWhere('c.farmer_id', 'like', $like);
            });
        }

        $overdue_list = $query->orderBy('c.contribution_date', 'asc')->get();

        $overdue = Contribution::where('status', 'Overdue');
        $total_overdue_amount  = (clone $overdue)->sum('amount');
        $total_overdue_records = (clone $overdue)->count();
        $total_farmers_overdue = (clone $overdue)->distinct('farmer_id')->count('farmer_id');
        $highest_overdue       = (clone $overdue)->max('amount') ?? 0;
        $pending_count         = Contribution::where('status', 'Pending')->count();

        // "Late Payment Penalty (%)" from the Settings page, shown on top of the overdue total.
        $late_penalty   = (float) SystemSetting::get('late_penalty', 0);
        $penalty_amount = round($total_overdue_amount * $late_penalty / 100, 2);
        $overdue_count         = $total_overdue_records;

        // Every active area, and any other that still has overdue records: code => "code – name".
        $areas = IrrigationArea::where('status', 'active')
            ->orWhereIn('area_code', DB::table('contributions as c')->join('farmers as f', 'c.farmer_id', '=', 'f.farmer_id')
                ->where('c.status', 'Overdue')->select('f.irrigation_area'))
            ->orderBy('area_code')->get()
            ->mapWithKeys(fn ($a) => [$a->area_code => $a->area_name ? "{$a->area_code} – {$a->area_name}" : $a->area_code])->all();

        return view('collector.overdue', compact(
            'overdue_list', 'total_overdue_amount', 'total_overdue_records',
            'total_farmers_overdue', 'highest_overdue', 'pending_count', 'overdue_count',
            'areas', 'filter_area', 'filter_from', 'filter_to', 'search', 'late_penalty', 'penalty_amount'
        ));
    }

    // "Mark as Paid" modal. Updating the model fires App\Observers\ContributionObserver,
    // which adds the amount to farmers.total_paid and emails the farmer.
    public function markPaid(Request $request)
    {
        $request->validate(['payment_method' => ['nullable', 'in:Cash,GCash']]);

        $contrib = Contribution::where('id', $this->intInput($request, 'id'))
            ->where('status', 'Overdue')
            ->first();

        if ($contrib) {
            $contrib->update([
                'status'         => 'Paid',
                'payment_method' => $request->input('payment_method') ?: $contrib->payment_method,
                'updated_by'     => Session::get('admin_id'),
            ]);
            AuditHelper::log('Update Contribution', 'Contributions',
                "Marked overdue receipt {$contrib->receipt_no} as Paid", Session::get('admin_id'));
        }

        return redirect()->route('collector.overdue.index', [
            'msg'          => 'paid',
            'paid_receipt' => $contrib->receipt_no ?? '',
        ]);
    }

    public function markPending(Request $request)
    {
        $contrib = Contribution::where('id', $this->intInput($request, 'id'))
            ->where('status', 'Overdue')
            ->first();

        if ($contrib) {
            $contrib->update(['status' => 'Pending', 'updated_by' => Session::get('admin_id')]);
            AuditHelper::log('Update Contribution', 'Contributions',
                "Moved overdue receipt {$contrib->receipt_no} back to Pending", Session::get('admin_id'));
        }

        return redirect()->route('collector.overdue.index', ['msg' => 'pending']);
    }

    // Void button on the Overdue page (overdue.js asks for the reason). Same rules as Admin\ContributionController::void.
    public function void(Request $request)
    {
        $data = $request->validate([
            'id'     => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:500'],
        ], ['reason.required' => 'Please give a reason for voiding this receipt.']);

        $contrib = Contribution::where('id', $data['id'])->where('status', 'Overdue')->first();
        if ($contrib) {
            $contrib->void($data['reason'], Session::get('admin_id'));
            AuditHelper::log('Void Contribution', 'Contributions',
                "Voided overdue receipt {$contrib->receipt_no} for farmer {$contrib->farmer_id} — Reason: {$data['reason']}", Session::get('admin_id'));
        }

        return redirect()->route('collector.overdue.index', ['msg' => 'voided']);
    }
}
