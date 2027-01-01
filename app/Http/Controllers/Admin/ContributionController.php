<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\PendingRegistration;
use App\Models\SystemSetting;
use App\Helpers\AuditHelper;
use App\Helpers\InvoiceHelper;
use App\Helpers\ReceiptHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

// farmers.total_paid is kept in sync by App\Observers\ContributionObserver.
class ContributionController extends Controller
{
    // The statuses the list can be filtered by.
    const STATUSES = ['Paid', 'Pending', 'Overdue', Contribution::VOIDED];

    public function index(Request $request)
    {
        $per_page = 10;
        $page     = max(1, $this->intInput($request, 'page', 1));
        $offset   = ($page - 1) * $per_page;

        // ?filter= is accepted too because dashboard and notification links use it.
        $filter_status = $request->input('status', $request->input('filter', ''));
        $filter_status = in_array($filter_status, self::STATUSES, true) ? $filter_status : '';
        $filter_from   = (string) $request->input('from', '');
        $filter_to     = (string) $request->input('to', '');
        $search        = trim((string) $request->input('search', ''));

        $q = DB::table('contributions as c')
            ->leftJoin('farmers as f', 'c.farmer_id', '=', 'f.farmer_id')
            ->select('c.*', 'f.name as farmer_name');

        if ($filter_status) $q->where('c.status', $filter_status);
        if ($filter_from)   $q->where('c.contribution_date', '>=', $filter_from);
        if ($filter_to)     $q->where('c.contribution_date', '<=', $filter_to);
        if ($search) {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $q->where(function ($sq) use ($like) {
                $sq->where('c.receipt_no', 'like', $like)
                   ->orWhere('c.farmer_id', 'like', $like)
                   ->orWhere('f.name', 'like', $like)
                   ->orWhere('c.cropping_season', 'like', $like);
            });
        }

        $total         = $q->count();
        $total_pages   = max(1, (int) ceil($total / $per_page));
        $contributions = $q->orderBy('c.contribution_date', 'desc')
                           ->orderBy('c.id', 'desc')
                           ->skip($offset)->take($per_page)->get();

        $total_records = Contribution::notVoided()->count();
        $total_paid    = Contribution::where('status', 'Paid')->sum('amount');
        $total_pending = Contribution::where('status', 'Pending')->sum('amount');
        $total_overdue = Contribution::where('status', 'Overdue')->sum('amount');
        $pending_count = Contribution::where('status', 'Pending')->count();
        $overdue_count = Contribution::where('status', 'Overdue')->count();

        $pending_reg_count = PendingRegistration::where('review_status', 'pending')->count();

        $farmers = Farmer::where('status', 'Active')
            ->orderBy('name')->get(['farmer_id', 'name']);

        // Read-only previews; the numbers are only retired once store() saves them.
        $next_receipt   = ReceiptHelper::peekNext();
        $next_invoice   = InvoiceHelper::peekNext();
        $gcash_qr_image = SystemSetting::get('gcash_qr_image');
        $current_page   = $page;

        return view('admin.contributions', compact(
            'contributions', 'farmers', 'total_paid', 'total_pending', 'total_overdue',
            'total_records', 'pending_count', 'overdue_count', 'next_receipt', 'next_invoice',
            'gcash_qr_image', 'pending_reg_count', 'filter_status', 'filter_from', 'filter_to', 'search',
            'total', 'current_page', 'total_pages', 'per_page', 'offset'
        ));
    }

    public function store(Request $request)
    {
        $adminId = Session::get('admin_id');
        $data = $request->validate([
            'receipt_no'        => ['required', 'string', 'max:20', 'unique:contributions,receipt_no'],
            'invoice_no'        => ['nullable', 'string', 'max:20', 'unique:contributions,invoice_no'],
            'farmer_id'         => ['required', 'exists:farmers,farmer_id'],
            'contribution_date' => ['required', 'date'],
            'amount'            => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'status'            => ['required', 'in:Paid,Pending,Overdue'],
            'payment_method'    => ['nullable', 'in:Cash,GCash'],
            'cropping_season'   => ['nullable', 'string', 'max:50'],
            'remarks'           => ['nullable', 'string'],
        ], ['farmer_id.required' => 'Please select a farmer from the list.']);

        $contribution = Contribution::create($data + ['recorded_by' => $adminId]);

        ReceiptHelper::retire($contribution->receipt_no);
        InvoiceHelper::retire($contribution->invoice_no);

        AuditHelper::log('Add Contribution', 'Contributions',
            "Added contribution receipt {$contribution->receipt_no} (invoice {$contribution->invoice_no}) for farmer {$contribution->farmer_id}, "
                . "amount ₱{$contribution->amount}, status {$contribution->status}",
            $adminId);

        return redirect()->route('admin.contributions.index', ['msg' => 'added']);
    }

    public function update(Request $request)
    {
        $adminId = Session::get('admin_id');
        $data = $request->validate([
            'id'                => ['required', 'integer', 'exists:contributions,id'],
            'contribution_date' => ['required', 'date'],
            'amount'            => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'status'            => ['required', 'in:Paid,Pending,Overdue'],
            'payment_method'    => ['nullable', 'in:Cash,GCash'],
            'cropping_season'   => ['nullable', 'string', 'max:50'],
            'remarks'           => ['nullable', 'string'],
        ]);

        $contribution = Contribution::find($data['id']);
        if ($contribution->status === Contribution::VOIDED) {
            return redirect()->route('admin.contributions.index')->withErrors(['id' => 'A voided receipt cannot be edited.']);
        }
        $changes = [
            'contribution_date' => $data['contribution_date'],
            'amount'            => $data['amount'],
            'status'            => $data['status'],
            'payment_method'    => $data['payment_method'] ?? null,
            'cropping_season'   => $data['cropping_season'] ?? null,
            'remarks'           => $data['remarks'] ?? null,
        ];
        $before = $contribution->only(array_keys($changes));
        $contribution->update($changes + ['updated_by' => $adminId]);

        AuditHelper::log('Update Contribution', 'Contributions',
            "Updated receipt {$contribution->receipt_no} for farmer {$contribution->farmer_id} — " . AuditHelper::changes($before, $changes),
            $adminId);

        return redirect()->route('admin.contributions.index', ['msg' => 'updated']);
    }

    // "Void" in the contributions table. The receipt is kept (status Voided, with who/when/why) instead of
    // deleted, so every issued receipt number stays on record; it drops out of every total.
    public function void(Request $request)
    {
        $adminId = Session::get('admin_id');
        $data = $request->validate([
            'id'     => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:500'],
        ], ['reason.required' => 'Please give a reason for voiding this receipt.']);

        $contrib = Contribution::find($data['id']);
        if ($contrib && $contrib->status !== Contribution::VOIDED) {
            $contrib->void($data['reason'], $adminId);
            AuditHelper::log('Void Contribution', 'Contributions',
                "Voided receipt {$contrib->receipt_no} for farmer {$contrib->farmer_id} (₱{$contrib->amount}) — Reason: {$data['reason']}",
                $adminId);
        }

        return redirect()->route('admin.contributions.index', ['msg' => 'voided']);
    }
}
