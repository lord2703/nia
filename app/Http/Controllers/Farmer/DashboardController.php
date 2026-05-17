<?php

namespace App\Http\Controllers\Farmer;

use App\Http\Controllers\Controller;
use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\Notification;
use App\Models\PendingRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
        $d = $request->all();

        // ── Validate portal credentials ───────────────────────────
        $username = trim($d['portal_username'] ?? '');
        $password = $d['portal_password'] ?? '';

        if (empty($username)) {
            return back()->withInput()->withErrors(['portal_username' => 'Username is required.']);
        }
        if (strlen($username) < 4) {
            return back()->withInput()->withErrors(['portal_username' => 'Username must be at least 4 characters.']);
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            return back()->withInput()->withErrors(['portal_username' => 'Username can only contain letters, numbers, and underscores.']);
        }
        if (empty($password) || strlen($password) < 6) {
            return back()->withInput()->withErrors(['portal_password' => 'Password must be at least 6 characters.']);
        }

        // Check if username is already taken in admin_users
        $usernameTaken = \App\Models\AdminUser::where('username', $username)->exists();
        if ($usernameTaken) {
            return back()->withInput()->withErrors(['portal_username' => 'This username is already taken. Please choose another.']);
        }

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

        // ── Save pending registration with hashed credentials ─────
        PendingRegistration::create([
            'farmer_id'           => $farmerId,
            'name'                => $d['name']                 ?? null,
            'irrigation_area'     => $d['irrigation_area']      ?? null,
            'contact'             => $d['contact']              ?? null,
            'email'               => $d['email']                ?: null,
            'date_of_birth'       => $d['date_of_birth']        ?: null,
            'address'             => $d['address']              ?: null,
            'farm_size'           => $d['farm_size']            ?: null,
            'crop_type'           => $d['crop_type']            ?: null,
            'notes'               => $d['notes']                ?: null,
            'civil_status'        => $d['civil_status']         ?: null,
            'occupation'          => $d['occupation']           ?: null,
            'education'           => $d['education']            ?: null,
            'spouse_name'         => $d['spouse_name']          ?: null,
            'num_children'        => $d['num_children']         ?: null,
            'birthplace'          => $d['birthplace']           ?: null,
            'tenurial_status'     => $tenurialStatus,
            'position_in_ia'      => $d['position_in_ia']       ?: null,
            'owner_name'          => $d['owner_name']           ?: null,
            'owner_address'       => $d['owner_address']        ?: null,
            'membership_fee_paid' => $d['membership_fee_paid']  ?: null,
            'receipt_no'          => $d['receipt_no']           ?: null,
            'date_of_payment'     => $d['date_of_payment']      ?: null,
            'status'              => 'Active',
            'submitted_by'        => null,
            'submitted_at'        => now(),
            'review_status'       => 'pending',
            // Portal credentials — stored hashed; account created on admin approval
            'portal_username'     => $username,
            'portal_password_hash'=> Hash::make($password),
        ]);

        // ── Notify admins ─────────────────────────────────────────
        Notification::create([
            'type'        => 'new_registration',
            'title'       => 'New Self-Registration Pending',
            'message'     => "A farmer ({$d['name']}) submitted a self-registration. Please review.",
            'link'        => 'admin/farmers?tab=pending',
            'for_role'    => 'admin',
            'for_user_id' => null,
            'ref_id'      => null,
            'created_at'  => now(),
        ]);

        return redirect()->route('farmer.login')
            ->with('success', 'Registration submitted! Please wait for admin approval. You will be able to log in using your chosen username and password once approved.');
    }
}