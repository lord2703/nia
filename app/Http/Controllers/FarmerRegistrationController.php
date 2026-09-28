<?php

namespace App\Http\Controllers;

use App\Helpers\FarmerHelper;
use App\Helpers\ReceiptHelper;
use App\Models\Notification;
use App\Models\PendingRegistration;
use Illuminate\Http\Request;

class FarmerRegistrationController extends Controller
{
    // The registration form is the modal on the public homepage (public/index.blade.php).
    public function showForm()
    {
        return redirect()->route('home');
    }

    // Self-registration from the public homepage; waits for admin approval in Admin\FarmerController.
    public function register(Request $request)
    {
        $request->validate(FarmerHelper::registrationRules());

        $reg = PendingRegistration::create(FarmerHelper::profileFromRequest($request) + [
            'farmer_id'     => FarmerHelper::nextFarmerId(),
            'status'        => 'Active',
            'submitted_by'  => null,
            'submitted_at'  => now(),
            'review_status' => 'pending',
        ]);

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

        return back()->with('success', 'Registration submitted successfully! Please wait for admin approval.');
    }
}
