<?php

namespace Database\Seeders;

use App\Helpers\ReceiptHelper;
use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\IrrigationArea;
use App\Models\PendingRegistration;
use Illuminate\Database\Seeder;

// Made-up members and payments for development, demos and staff training, so real member records
// never have to be copied onto a developer's computer (docs/privacy-and-data-protection.md).
// Run: php artisan db:seed --class=SampleDataSeeder
class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->error('Sample data is never added to the live system.');
            return;
        }
        if (Farmer::exists()) {
            $this->command->warn('This database already has farmers; sample data was not added so it is not mixed with real records.');
            return;
        }

        foreach ([['IA-001', 'Upper Canal', 'Poblacion'], ['IA-002', 'Lower Canal', 'Capoyuan'], ['IA-003', 'East Lateral', 'Igtunarum']] as [$code, $name, $place]) {
            IrrigationArea::firstOrCreate(['area_code' => $code], ['area_name' => $name, 'location' => $place, 'status' => 'active']);
        }

        $farmers = [
            ['F001', 'Sample Farmer One', 'IA-001', 1.50, 'Rice'],
            ['F002', 'Sample Farmer Two', 'IA-001', 2.00, 'Rice'],
            ['F003', 'Sample Farmer Three', 'IA-002', 0.75, 'Vegetables'],
            ['F004', 'Sample Farmer Four', 'IA-002', 1.25, 'Corn'],
            ['F005', 'Sample Farmer Five', 'IA-003', 3.00, 'Mixed'],
            ['F006', 'Sample Farmer Six', 'IA-003', 1.00, 'Rice'],
        ];
        foreach ($farmers as $i => [$id, $name, $area, $size, $crop]) {
            Farmer::create([
                'farmer_id' => $id, 'name' => $name, 'irrigation_area' => $area, 'contact' => '0917000000' . ($i + 1),
                'address' => 'Barbaza, Antique', 'farm_size' => $size, 'crop_type' => $crop, 'status' => 'Active',
                'membership_fee_paid' => 100, 'membership_status' => 'Paid', 'total_paid' => 100,
            ]);
        }

        // Contributions go through the model, so ContributionObserver adds the Paid ones to total_paid.
        $receipt = ReceiptHelper::highestIssued();
        $payments = [
            ['F001', 2000, 'Paid', 'Wet Season', '-5 months'], ['F001', 2000, 'Paid', 'Dry Season', '-1 month'],
            ['F002', 1500, 'Paid', 'Wet Season', '-5 months'], ['F003', 1500, 'Paid', 'Wet Season', '-4 months'],
            ['F004', 1500, 'Overdue', 'Wet Season', '-3 months'], ['F005', 2500, 'Pending', 'Dry Season', '-10 days'],
            ['F006', 1500, 'Paid', 'Wet Season', '-3 months'],
        ];
        foreach ($payments as [$fid, $amount, $status, $season, $when]) {
            $receiptNo = ReceiptHelper::format(++$receipt);
            Contribution::create([
                'receipt_no' => $receiptNo, 'farmer_id' => $fid, 'contribution_date' => now()->modify($when)->toDateString(),
                'amount' => $amount, 'status' => $status, 'payment_method' => 'Cash', 'cropping_season' => $season,
            ]);
            ReceiptHelper::retire($receiptNo);
        }

        PendingRegistration::create([
            'farmer_id' => 'F007', 'name' => 'Sample Applicant', 'irrigation_area' => 'IA-001', 'contact' => '09170000007',
            'address' => 'Barbaza, Antique', 'status' => 'Active', 'review_status' => 'pending', 'submitted_at' => now(), 'privacy_consent_at' => now(),
        ]);

        $this->command->info('Added 6 sample farmers, 7 payments and 1 pending registration (all made up).');
    }
}
