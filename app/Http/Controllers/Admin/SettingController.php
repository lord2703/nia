<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\IrrigationArea;
use App\Models\PendingRegistration;
use App\Helpers\AuditHelper;
use App\Services\DatabaseBackup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    private array $defaults = [
        'site_name'           => 'BFIA Portal',
        'site_email'          => 'info@nia.gov.ph',
        'hotline'             => '(02) 8929-6071',
        'login_attempts'      => '5',
        'session_timeout'     => '3600',
        'default_rate'        => '1500',
        'grace_period'        => '30',
        'late_penalty'        => '2',
        'fiscal_year'         => '',
        'email_notifications' => '1',
        'payment_reminders'   => '1',
        'delinquency_alerts'  => '1',
        'auto_reports'        => '0',
        'backup_email'        => '0',
        // How the public "Check Status" finds a member (PublicController): by name/ID, or Farmer ID + contact digits.
        'public_lookup'       => 'name',
    ];

    public function index()
    {
        $pending_reg_count = PendingRegistration::where('review_status', 'pending')->count();

        foreach ($this->defaults as $k => $v) {
            SystemSetting::firstOrCreate(
                ['setting_key' => $k],
                ['setting_value' => $k === 'fiscal_year' ? now()->year : $v]
            );
        }

        $settings = SystemSetting::all()->pluck('setting_value', 'setting_key')->toArray();

        $default_rate    = (float)($settings['default_rate'] ?? 1500);
        $grace_period    = (int)  ($settings['grace_period'] ?? 30);
        $fiscal_year     = (int)  ($settings['fiscal_year']  ?? now()->year);
        $gcash_qr_image  = $settings['gcash_qr_image'] ?? null;

        $delinquent_count = Farmer::where('status', 'Active')
            ->whereNotNull('farm_size')
            ->whereRaw('total_paid < (farm_size * ?)', [$default_rate])
            ->count();

        $overdue_grace_count = Contribution::where('status', 'Pending')
            ->whereRaw("contribution_date < DATE_SUB(CURDATE(), INTERVAL ? DAY)", [$grace_period])
            ->count();

        $annual_collected = Contribution::where('status', 'Paid')
            ->whereYear('contribution_date', $fiscal_year)
            ->sum('amount');

        return view('admin.settings', compact(
            'settings', 'pending_reg_count', 'delinquent_count',
            'overdue_grace_count', 'annual_collected', 'default_rate',
            'grace_period', 'fiscal_year', 'gcash_qr_image'
        ) + ['backups' => app(DatabaseBackup::class)->list()]);
    }

    public function save(Request $request)
    {
        $adminId = Session::get('admin_id');

        $validated = $request->validate([
            'org_name'      => 'required|string|max:150',
            'contact_email' => 'nullable|email|max:150',
            'contact_phone' => 'nullable|string|max:30',
            'dpo_name'      => 'nullable|string|max:100',
            'dpo_email'     => 'nullable|email|max:100',
            'data_location' => 'nullable|string|max:100',
            'default_rate'  => 'required|numeric|min:0|max:99999999.99',
            'grace_period'  => 'required|integer|min:0|max:3650',
            'late_penalty'  => 'required|numeric|min:0|max:100',
            'fiscal_year'   => 'required|integer|min:2000|max:2100',
            'login_attempts'  => 'required|integer|min:1|max:20',
            'session_timeout' => 'required|integer|min:5|max:1440',
            'public_lookup'   => 'nullable|in:name,id_contact',
        ], [], [
            'org_name'      => 'Organisation Name',
            'contact_email' => 'Contact Email',
            'contact_phone' => 'Contact Phone',
            'dpo_name'      => 'Data Protection Officer',
            'dpo_email'     => 'Data Protection Officer Email',
            'data_location' => 'Data Storage Location',
            'default_rate'  => 'Default Rate',
            'grace_period'  => 'Grace Period',
            'late_penalty'  => 'Late Payment Penalty',
            'fiscal_year'   => 'Current Fiscal Year',
            'login_attempts'  => 'Max Login Attempts',
            'session_timeout' => 'Session Timeout',
        ]);

        $map = [
            'site_name'           => $validated['org_name'],
            'site_email'          => $validated['contact_email'] ?? '',
            'hotline'             => $validated['contact_phone'] ?? '',
            'dpo_name'            => $validated['dpo_name'] ?? '',
            'dpo_email'           => $validated['dpo_email'] ?? '',
            'data_location'       => $validated['data_location'] ?? '',
            'default_rate'        => $validated['default_rate'],
            'grace_period'        => $validated['grace_period'],
            'late_penalty'        => $validated['late_penalty'],
            'fiscal_year'         => $validated['fiscal_year'],
            // Read by LoginController (attempt limit) and EnforcesSessionTimeout (idle seconds).
            'login_attempts'      => $validated['login_attempts'],
            'session_timeout'     => $validated['session_timeout'] * 60,
            'email_notifications' => $request->email_notifications === '1' ? '1' : '0',
            'payment_reminders'   => $request->payment_reminders   === '1' ? '1' : '0',
            'delinquency_alerts'  => $request->delinquency_alerts  === '1' ? '1' : '0',
            'auto_reports'        => $request->auto_reports        === '1' ? '1' : '0',
            'backup_email'        => $request->backup_email        === '1' ? '1' : '0',
            'public_lookup'       => $validated['public_lookup'] ?? SystemSetting::get('public_lookup', 'name'),
        ];

        $before = SystemSetting::whereIn('setting_key', array_keys($map))->pluck('setting_value', 'setting_key')->toArray();
        foreach ($map as $k => $v) {
            SystemSetting::updateOrCreate(['setting_key' => $k], ['setting_value' => $v]);
        }

        AuditHelper::log('Update Settings', 'Settings', 'Updated system settings — ' . AuditHelper::changes($before, $map), $adminId);

        // saveSettings() in settings.js posts via fetch and expects JSON.
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Settings saved successfully.']);
        }

        return redirect()->route('admin.settings.index', ['msg' => 'saved']);
    }

    // "Back Up Now" on the Backups card; same command as the nightly schedule.
    public function backupNow()
    {
        $code = Artisan::call('backup:run');
        $msg  = $code === 0
            ? 'Backup created and verified.'
            : 'The backup failed. The error was saved in the log, and an alert was added to the notification bell.';

        AuditHelper::log('Manual Backup', 'Settings', $code === 0 ? 'Started a manual database backup.' : 'Manual database backup failed.', Session::get('admin_id'));

        return redirect()->route('admin.settings.index', ['tab' => 'backups'])->with('backup_msg', $msg);
    }

    public function downloadBackup(string $name, DatabaseBackup $backup)
    {
        $path = $backup->absolutePath($name) ?? abort(404);
        AuditHelper::log('Download Backup', 'Settings', "Downloaded backup {$name}.", Session::get('admin_id'));

        return response()->download($path, $name, ['Content-Type' => 'application/octet-stream']);
    }

    public function getSetting(Request $request)
    {
        $key = $request->input('key', '');
        $row = SystemSetting::where('setting_key', $key)->first();
        return response()->json([
            'success' => (bool)$row,
            'value'   => $row ? $row->setting_value : null,
        ]);
    }

    // ── GCash QR code ─────────────────────────────────────────────
    // Stored as a data URI in system_settings (not on disk) so it survives redeploys
    // on hosts with an ephemeral filesystem. Shown in the admin Contributions modals
    // and on the collector Record Payment page.
    public function uploadGcashQr(Request $request)
    {
        $adminId = Session::get('admin_id');

        $request->validate([
            'qr_image' => 'required|image|mimes:png,jpg,jpeg|max:2048',
        ]);

        $file     = $request->file('qr_image');
        $mime     = $file->getMimeType();
        $base64   = base64_encode(file_get_contents($file->getRealPath()));
        $dataUri  = "data:{$mime};base64,{$base64}";

        SystemSetting::set('gcash_qr_image', $dataUri);

        AuditHelper::log('Update Settings', 'Settings', 'Uploaded GCash QR code', $adminId);

        return response()->json([
            'success' => true,
            'message' => 'GCash QR code uploaded successfully.',
            'qr'      => $dataUri,
        ]);
    }

    public function removeGcashQr(Request $request)
    {
        $adminId = Session::get('admin_id');
        SystemSetting::set('gcash_qr_image', null);
        AuditHelper::log('Update Settings', 'Settings', 'Removed GCash QR code', $adminId);
        return response()->json(['success' => true, 'message' => 'GCash QR code removed.']);
    }

    public function getAreas()
    {
        $areas = IrrigationArea::orderByRaw("CAST(SUBSTRING(area_code, 4) AS UNSIGNED)")->get();
        return response()->json(['success' => true, 'areas' => $areas]);
    }

    public function addArea(Request $request)
    {
        $adminId   = Session::get('admin_id');
        $area_code = strtoupper(trim($request->area_code ?? ''));
        $area_name = trim($request->area_name ?? '');
        $location  = trim($request->location  ?? '');

        if (!$area_code || !$area_name) {
            return response()->json(['success' => false, 'message' => 'Area code and name are required.']);
        }

        // Column sizes in the irrigation_areas table.
        if (strlen($area_code) > 20 || mb_strlen($area_name) > 100 || mb_strlen($location) > 200) {
            return response()->json(['success' => false, 'message' => 'Area code must be at most 20 characters, name 100 and location 200.']);
        }

        if (IrrigationArea::where('area_code', $area_code)->exists()) {
            return response()->json(['success' => false, 'message' => "Area code '$area_code' already exists."]);
        }

        IrrigationArea::create([
            'area_code' => $area_code,
            'area_name' => $area_name,
            'location'  => $location ?: null,
            'status'    => 'active',
        ]);

        AuditHelper::log('Add Irrigation Area', 'Settings',
            "Added irrigation area: $area_code — $area_name" . ($location ? " ($location)" : ''),
            $adminId);

        return response()->json(['success' => true, 'message' => "Area $area_code added successfully."]);
    }

    public function deleteArea(Request $request)
    {
        $adminId   = Session::get('admin_id');
        $area_code = trim($request->area_code ?? '');

        if (!$area_code) {
            return response()->json(['success' => false, 'message' => 'No area code provided.']);
        }

        $farmerCount = Farmer::where('irrigation_area', $area_code)->count();
        if ($farmerCount > 0) {
            return response()->json([
                'success' => false,
                'message' => "Cannot delete $area_code — $farmerCount farmer(s) are assigned to it.",
            ]);
        }

        IrrigationArea::where('area_code', $area_code)->delete();

        AuditHelper::log('Delete Irrigation Area', 'Settings',
            "Deleted irrigation area: $area_code", $adminId);

        return response()->json(['success' => true, 'message' => "Area $area_code deleted."]);
    }

    public function toggleArea(Request $request)
    {
        $adminId   = Session::get('admin_id');
        $area_code = trim($request->area_code ?? '');
        $area      = IrrigationArea::where('area_code', $area_code)->first();

        if (!$area) {
            return response()->json(['success' => false, 'message' => 'Area not found.']);
        }

        $newStatus = $area->status === 'active' ? 'inactive' : 'active';
        $area->update(['status' => $newStatus]);

        AuditHelper::log('Toggle Irrigation Area', 'Settings',
            "Set area $area_code to $newStatus", $adminId);

        return response()->json(['success' => true, 'status' => $newStatus, 'message' => "Area $area_code set to $newStatus."]);
    }
}