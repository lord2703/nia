<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\PendingRegistration;
use App\Helpers\AuditHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class ContributionController extends Controller
{
    public function index(Request $request)
    {
        $adminId    = Session::get('admin_id');
        $per_page   = 10;
        $page       = max(1, (int)($request->page ?? 1));
        $offset     = ($page - 1) * $per_page;

        $filter_status = $request->status  ?? '';
        $filter_from   = $request->from    ?? '';
        $filter_to     = $request->to      ?? '';
        $search        = $request->search  ?? '';

        $q = DB::table('contributions as c')
            ->leftJoin('farmers as f', 'c.farmer_id', '=', 'f.farmer_id')
            ->select('c.*', 'f.name as farmer_name');

        if ($filter_status) $q->where('c.status', $filter_status);
        if ($filter_from)   $q->where('c.contribution_date', '>=', $filter_from);
        if ($filter_to)     $q->where('c.contribution_date', '<=', $filter_to);
        if ($search) {
            $q->where(function($sq) use ($search) {
                $sq->where('c.receipt_no',  'like', "%$search%")
                   ->orWhere('c.farmer_id', 'like', "%$search%")
                   ->orWhere('f.name',      'like', "%$search%");
            });
        }

        $total_records = $q->count();
        $total_pages   = max(1, ceil($total_records / $per_page));
        $contributions = $q->orderBy('c.contribution_date', 'desc')
                           ->orderBy('c.id', 'desc')
                           ->skip($offset)->take($per_page)->get();

        $total_paid    = Contribution::where('status', 'Paid')->sum('amount');
        $total_pending = Contribution::where('status', 'Pending')->sum('amount');
        $total_overdue = Contribution::where('status', 'Overdue')->sum('amount');
        $total         = $total_paid + $total_pending + $total_overdue;
        $pending_count = Contribution::where('status', 'Pending')->count();
        $overdue_count = Contribution::where('status', 'Overdue')->count();

        $pending_reg_count = PendingRegistration::where('review_status', 'pending')->count();

        $farmers = Farmer::where('status', 'Active')
            ->orderBy('name')->get(['farmer_id', 'name']);

        // next resibo — read-only "what would be next" preview. The
        // actual retirement of a number happens in store(), so opening
        // this page never burns a number that doesn't get used.
        $next_receipt = \App\Helpers\ReceiptHelper::peekNext();
        $next_invoice = \App\Helpers\InvoiceHelper::peekNext();
        $seasons = ['Wet Season', 'Dry Season'];

        $current_page = $page; 

        return view('admin.contributions', compact(
            'contributions', 'farmers', 'total_paid', 'total_pending', 'total_overdue',
            'total_records', 'pending_count', 'overdue_count', 'next_receipt', 'next_invoice', 'seasons',
            'pending_reg_count', 'filter_status', 'filter_from', 'filter_to', 'search',
            'total', 'current_page', 'total_pages', 'per_page', 'offset'
        ));
    }

    public function store(Request $request)
    {
        $adminId = Session::get('admin_id');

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

        if ($request->status === 'Paid') {
            Farmer::where('farmer_id', $request->farmer_id)
                ->increment('total_paid', $request->amount);
        }

        \App\Helpers\ReceiptHelper::retire($request->receipt_no);
        \App\Helpers\InvoiceHelper::retire($request->invoice_no);

        AuditHelper::log('Add Contribution', 'Contributions',
            "Added contribution receipt {$request->receipt_no} (invoice {$request->invoice_no}) for farmer {$request->farmer_id}, amount ₱{$request->amount}, status {$request->status}",
            $adminId);

        return redirect()->route('admin.contributions.index', ['msg' => 'added']);
    }

    public function update(Request $request)
    {
        $adminId    = Session::get('admin_id');
        $id         = $request->id;
        $old        = Contribution::find($id);
        if (!$old) return redirect()->route('admin.contributions.index');

        $old_status = $old->status;
        $old_amount = (float)$old->amount;
        $fid        = $old->farmer_id;
        $new_status = $request->status;
        $new_amount = (float)$request->amount;

        $old->update([
            'contribution_date' => $request->contribution_date,
            'amount'            => $new_amount,
            'status'            => $new_status,
            'payment_method'    => $request->payment_method ?: null,
            'cropping_season'   => $request->cropping_season ?: null,
            'remarks'           => $request->remarks ?: null,
        ]);

        // Adjust total_paid on farmer
        $was_paid = ($old_status === 'Paid');
        $now_paid = ($new_status === 'Paid');
        if ($was_paid && !$now_paid) {
            Farmer::where('farmer_id', $fid)->decrement('total_paid', $old_amount);
        } elseif (!$was_paid && $now_paid) {
            Farmer::where('farmer_id', $fid)->increment('total_paid', $new_amount);
        } elseif ($was_paid && $now_paid && $old_amount !== $new_amount) {
            $diff = $new_amount - $old_amount;
            if ($diff > 0) Farmer::where('farmer_id', $fid)->increment('total_paid', $diff);
            else           Farmer::where('farmer_id', $fid)->decrement('total_paid', abs($diff));
        }

        AuditHelper::log('Update Contribution', 'Contributions',
            "Updated contribution ID $id for farmer $fid — status: {$old_status} to {$new_status}, amount: P{$old_amount} to P{$new_amount}",
            $adminId);

        return redirect()->route('admin.contributions.index', ['msg' => 'updated']);
    }

    public function destroy(Request $request)
    {
        $adminId = Session::get('admin_id');
        $contrib = Contribution::find($request->id);
        if ($contrib) {
            if ($contrib->status === 'Paid') {
                Farmer::where('farmer_id', $contrib->farmer_id)
                    ->decrement('total_paid', $contrib->amount);
            }
            AuditHelper::log('Delete Contribution', 'Contributions',
                "Deleted contribution receipt {$contrib->receipt_no} for farmer {$contrib->farmer_id}",
                $adminId);
            $contrib->delete();
        }
        return redirect()->route('admin.contributions.index', ['msg' => 'deleted']);
    }
}