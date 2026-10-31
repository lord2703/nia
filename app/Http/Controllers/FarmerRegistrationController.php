<?php

namespace App\Http\Controllers;

use App\Helpers\FarmerHelper;
use App\Helpers\ReceiptHelper;
use App\Models\IrrigationArea;
use App\Models\Notification;
use App\Models\PendingRegistration;
use App\Models\SystemSetting;
use Illuminate\Http\Request;

class FarmerRegistrationController extends Controller
{
    const SUCCESS_MESSAGE = 'Registration submitted successfully! Please wait for admin approval.';

    // Old /farmer address; the form has its own page now.
    public function showForm()
    {
        return redirect()->route('farmer.registration');
    }

    // Public registration page (public/register.blade.php), linked from the homepage "Register" buttons.
    // After a successful submit the same page shows a thank-you message instead of the form.
    public function create()
    {
        $areas = IrrigationArea::where('status', 'active')
            ->orderByRaw("CAST(SUBSTRING(area_code, 4) AS UNSIGNED)")
            ->get(['area_code', 'area_name', 'location']);

        return view('public.register', [
            'areas'        => $areas,
            'next_receipt' => ReceiptHelper::peekNext(),
            // "Need help?" in the side panel (Settings → Organisation Details).
            'contactPhone' => SystemSetting::get('hotline'),
            'contactEmail' => SystemSetting::get('site_email'),
        ]);
    }

    // Self-registration from the public homepage; waits for admin approval in Admin\FarmerController.
    public function register(Request $request)
    {
        // "website" is a hidden trap field (public/register.blade.php) that people never see but form-filling
        // bots do. Pretend it worked so the bot moves on, and save nothing.
        if ($request->filled('website')) {
            return redirect()->route('farmer.registration')->with('success', self::SUCCESS_MESSAGE);
        }

        $request->validate(FarmerHelper::registrationRules(), FarmerHelper::registrationMessages());

        $reg = FarmerHelper::createWithNextFarmerId(fn($id) => PendingRegistration::create(FarmerHelper::profileFromRequest($request) + [
            'farmer_id'     => $id,
            'status'        => 'Active',
            'submitted_by'  => null,
            'submitted_at'  => now(),
            'review_status' => 'pending',
        ]));

        ReceiptHelper::retire($reg->receipt_no);

        // ref_id matches what Admin\NotificationController::get() checks, so it won't add a second alert.
        Notification::create([
            'type'        => 'new_registration',
            'title'       => 'New Farmer Registration Pending',
            'message'     => "{$reg->name} ({$reg->farmer_id}) submitted a self-registration. Please review.",
            'link'        => 'admin/farmers?tab=pending',
            'for_role'    => 'admin',
            'for_user_id' => null,
            'ref_id'      => $reg->id,
            'created_at'  => now(),
        ]);

        return redirect()->route('farmer.registration')->with('success', self::SUCCESS_MESSAGE);
    }
}
