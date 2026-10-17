<?php

namespace App\Http\Controllers;

use App\Helpers\FarmerHelper;
use App\Helpers\ReceiptHelper;
use App\Models\Notification;
use App\Models\PendingRegistration;
use Illuminate\Http\Request;

class FarmerRegistrationController extends Controller
{
    const SUCCESS_MESSAGE = 'Registration submitted successfully! Please wait for admin approval.';

    // The registration form is the modal on the public homepage (public/index.blade.php).
    public function showForm()
    {
        return redirect()->route('home');
    }

    // Self-registration from the public homepage; waits for admin approval in Admin\FarmerController.
    public function register(Request $request)
    {
        // "website" is a hidden trap field (public/index.blade.php) that people never see but form-filling
        // bots do. Pretend it worked so the bot moves on, and save nothing.
        if ($request->filled('website')) {
            return redirect()->route('home')->with('success', self::SUCCESS_MESSAGE);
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

        return redirect()->route('home')->with('success', self::SUCCESS_MESSAGE);
    }
}
