<?php

namespace App\Http\Controllers\Farmer;

use App\Http\Controllers\Controller;
use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\Notification;
use App\Models\PendingRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class DashboardController extends Controller
{
    public function index()
    {
        $farmerId = Session::get('farmer_id');
        $userId   = Session::get('farmer_user_id');

        $stats = (object) [
            'paid_amt'      => (float) Contribution::where('farmer_id', $farmerId)->where('status', 'Paid')->sum('amount'),
            'pending_amt'   => (float) Contribution::where('farmer_id', $farmerId)->where('status', 'Pending')->sum('amount'),
            'overdue_amt'   => (float) Contribution::where('farmer_id', $farmerId)->where('status', 'Overdue')->sum('amount'),
            'paid_count'    => (int)   Contribution::where('farmer_id', $farmerId)->where('status', 'Paid')->count(),
            'pending_count' => (int)   Contribution::where('farmer_id', $farmerId)->where('status', 'Pending')->count(),
            'overdue_count' => (int)   Contribution::where('farmer_id', $farmerId)->where('status', 'Overdue')->count(),
        ];

        $seasonal = DB::table('contributions')
            ->where('farmer_id', $farmerId)
            ->whereNotNull('cropping_season')
            ->select(
                'cropping_season',
                DB::raw("COALESCE(SUM(CASE WHEN status='Paid'    THEN amount ELSE 0 END),0) as paid"),
                DB::raw("COALESCE(SUM(CASE WHEN status='Pending' THEN amount ELSE 0 END),0) as pending"),
                DB::raw("COALESCE(SUM(CASE WHEN status='Overdue' THEN amount ELSE 0 END),0) as overdue")
            )
            ->groupBy('cropping_season')
            ->orderBy('cropping_season', 'desc')
            ->get();

        $recent = Contribution::where('farmer_id', $farmerId)
            ->orderBy('contribution_date', 'desc')
            ->limit(5)
            ->get();

        $notif_count = Notification::where(function ($q) use ($userId) {
                $q->where('for_role', 'farmer')
                  ->orWhere('for_user_id', $userId);
            })
            ->where('is_read', 0)
            ->count();

        return view('farmer.dashboard', compact('stats', 'seasonal', 'recent', 'notif_count'));
    }

    public function register(Request $request)
    {
        // ── Generate next farmer ID ───────────────────────────────
        $lastFarmer  = Farmer::orderBy('id', 'desc')->value('farmer_id');
        $lastPending = PendingRegistration::orderBy('id', 'desc')->value('farmer_id');
        $nums = [1];
        if ($lastFarmer  && preg_match('/F(\d+)/', $lastFarmer,  $m)) $nums[] = (int)$m[1] + 1;
        if ($lastPending && preg_match('/F(\d+)/', $lastPending, $m)) $nums[] = (int)$m[1] + 1;
        $farmerId = 'F' . str_pad(max($nums), 3, '0', STR_PAD_LEFT);

        // ── Handle tenurial_status array ──────────────────────────
        $tenurialArr = $request->input('tenurial_status', []);
        if ($request->filled('tenurial_others')) {
            $tenurialArr[] = $request->input('tenurial_others');
        }
        $tenurialStatus = !empty($tenurialArr) ? implode(', ', $tenurialArr) : null;

        // ── Save pending registration ─────────────────────────────
        PendingRegistration::create([
            'farmer_id'           => $farmerId,
            'name'                => $request->input('name'),
            'irrigation_area'     => $request->input('irrigation_area'),
            'contact'             => $request->input('contact'),
            'email'               => $request->input('email')               ?: null,
            'date_of_birth'       => $request->input('date_of_birth')       ?: null,
            'address'             => $request->input('address')             ?: null,
            'farm_size'           => $request->input('farm_size')           ?: null,
            'crop_type'           => $request->input('crop_type')           ?: null,
            'notes'               => $request->input('notes')               ?: null,
            'civil_status'        => $request->input('civil_status')        ?: null,
            'occupation'          => $request->input('occupation')          ?: null,
            'education'           => $request->input('education')           ?: null,
            'spouse_name'         => $request->input('spouse_name')         ?: null,
            'num_children'        => $request->input('num_children')        ?: null,
            'birthplace'          => $request->input('birthplace')          ?: null,
            'tenurial_status'     => $tenurialStatus,
            'position_in_ia'      => $request->input('position_in_ia')      ?: null,
            'owner_name'          => $request->input('owner_name')          ?: null,
            'owner_address'       => $request->input('owner_address')       ?: null,
            'membership_fee_paid' => $request->input('membership_fee_paid') ?: null,
            'receipt_no'          => $request->input('receipt_no')          ?: null,
            'date_of_payment'     => $request->input('date_of_payment')     ?: null,
            'status'              => 'Active',
            'submitted_by'        => null,
            'submitted_at'        => now(),
            'review_status'       => 'pending',
        ]);

        // ── Notify admins ─────────────────────────────────────────
        Notification::create([
            'type'        => 'new_registration',
            'title'       => 'New Farmer Registration Pending',
            'message'     => "A farmer ({$request->input('name')}) submitted a registration. Please review.",
            'link'        => 'admin/farmers?tab=pending',
            'for_role'    => 'admin',
            'for_user_id' => null,
            'ref_id'      => null,
            'created_at'  => now(),
        ]);

        return back()->with('success', 'Registration submitted successfully! Please wait for admin approval.');
    }
}