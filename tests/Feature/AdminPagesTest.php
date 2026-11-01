<?php

namespace Tests\Feature;

use App\Mail\MonthlyReportReady;
use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\Notification;
use App\Models\PendingRegistration;
use App\Models\SystemSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_staff_page_renders(): void
    {
        $this->makeFarmer();
        $this->actingAsStaff('admin');
        foreach (['dashboard', 'farmers', 'farmers/register', 'contributions', 'reports', 'audit', 'users', 'settings', 'profile'] as $page) {
            $this->get("/admin/{$page}")->assertOk();
        }

        $this->actingAsStaff('collector');
        foreach (['dashboard', 'record', 'contributions', 'overdue', 'receipts', 'farmers', 'farmers/register', 'profile'] as $page) {
            $this->get("/collector/{$page}")->assertOk();
        }

        $this->get('/')->assertOk();
        $this->get('/farmer/register')->assertOk();
        $this->get('/farmer')->assertRedirect('/farmer/register');
    }

    public function test_editing_a_farmer_keeps_fields_the_modal_does_not_show(): void
    {
        $this->makeFarmer('F001', ['education' => 'College', 'birthplace' => 'Iloilo', 'owner_name' => 'Owner X']);
        $this->actingAsStaff('admin');

        $this->post('/admin/farmers/edit', [
            'farmer_id' => 'F001', 'name' => 'Juan Edited', 'irrigation_area' => 'IA-001',
            'contact' => '0917', 'status' => 'Active', 'tenurial_status' => 'Tag-iya',
        ])->assertRedirect();

        $farmer = Farmer::find('F001');
        $this->assertSame('Juan Edited', $farmer->name);
        $this->assertSame('College', $farmer->education);
        $this->assertSame('Iloilo', $farmer->birthplace);
        $this->assertSame('Owner X', $farmer->owner_name);
    }

    public function test_registration_rejects_too_many_tenurial_options_instead_of_crashing(): void
    {
        $this->makeFarmer();
        $all = ['Tag-iya', 'Agsador', 'Ariendador', 'Porsientador', 'Amortizing Owner'];
        $form = ['name' => 'New Farmer', 'irrigation_area' => 'IA-001', 'contact' => '0917', 'date_of_birth' => '1980-05-05', 'address' => 'Barbaza', 'privacy_consent' => '1'];

        $this->post('/farmer/register', $form + ['tenurial_status' => $all])->assertSessionHasErrors('tenurial_status');
        $this->post('/farmer/register', $form + ['tenurial_status' => ['Tag-iya', 'Agsador']])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pending_registrations', ['name' => 'New Farmer', 'tenurial_status' => 'Tag-iya, Agsador']);
    }

    public function test_registrations_get_their_own_ids_and_approving_twice_adds_the_farmer_once(): void
    {
        $this->makeFarmer();
        $form = ['irrigation_area' => 'IA-001', 'contact' => '0917', 'date_of_birth' => '1980-05-05', 'address' => 'Barbaza', 'tenurial_status' => ['Tag-iya'], 'privacy_consent' => '1'];
        $this->post('/farmer/register', $form + ['name' => 'First Farmer'])->assertSessionHasNoErrors();
        $this->post('/farmer/register', $form + ['name' => 'Second Farmer'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pending_registrations', ['name' => 'First Farmer', 'farmer_id' => 'F002']);
        $this->assertDatabaseHas('pending_registrations', ['name' => 'Second Farmer', 'farmer_id' => 'F003']);

        $this->actingAsStaff('admin');
        $regId = PendingRegistration::where('farmer_id', 'F002')->value('id');
        $this->post('/admin/farmers/approve', ['reg_id' => $regId])->assertRedirect();
        $this->post('/admin/farmers/approve', ['reg_id' => $regId])->assertRedirect();
        $this->post('/admin/farmers/reject', ['reg_id' => $regId])->assertRedirect();

        $this->assertSame(1, Farmer::where('farmer_id', 'F002')->count());
        $this->assertDatabaseHas('pending_registrations', ['id' => $regId, 'review_status' => 'approved']);
    }

    public function test_deleted_alerts_are_not_recreated_by_the_next_poll(): void
    {
        $this->makeFarmer();
        Contribution::create(['receipt_no' => 'C100', 'farmer_id' => 'F001', 'contribution_date' => '2026-09-01', 'amount' => 200, 'status' => 'Overdue']);
        $this->actingAsStaff('admin');

        $this->getJson('/admin/ajax/get-notifications')->assertJsonPath('unread_count', 1);
        $this->postJson('/admin/ajax/delete-notifications', ['ids' => 'all'])->assertJsonPath('success', true);
        $this->getJson('/admin/ajax/get-notifications')->assertJsonPath('unread_count', 0);
        $this->assertSame(0, Notification::count());
    }

    public function test_monthly_report_is_built_saved_and_emailed(): void
    {
        Mail::fake();
        Storage::fake('local');
        $this->makeFarmer();
        $this->actingAsStaff('admin');
        SystemSetting::set('auto_reports', '1');

        $lastMonth = now('Asia/Manila')->subMonthNoOverflow();
        Contribution::create([
            'receipt_no' => 'C200', 'farmer_id' => 'F001', 'amount' => 1500, 'status' => 'Paid',
            'contribution_date' => $lastMonth->copy()->startOfMonth()->addDays(3)->toDateString(),
        ]);

        $this->artisan('reports:auto-generate', ['--force' => true])->assertSuccessful();

        $file = 'reports/Monthly_Collection_Report_' . $lastMonth->copy()->startOfMonth()->toDateString()
            . '_to_' . $lastMonth->copy()->endOfMonth()->toDateString() . '.csv';
        Storage::disk('local')->assertExists($file);
        $this->assertStringContainsString('C200', Storage::disk('local')->get($file));
        Mail::assertSent(MonthlyReportReady::class, fn($mail) => $mail->recordCount === 1 && $mail->totalCollected == 1500.0);
    }
}
