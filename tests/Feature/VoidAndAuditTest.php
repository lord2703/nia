<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\SystemSetting;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoidAndAuditTest extends TestCase
{
    use RefreshDatabase;

    private function paid(string $receipt = 'C100', float $amount = 500): Contribution
    {
        return Contribution::create(['receipt_no' => $receipt, 'farmer_id' => 'F001', 'contribution_date' => '2026-09-01', 'amount' => $amount, 'status' => 'Paid']);
    }

    public function test_voiding_keeps_the_receipt_removes_it_from_totals_and_needs_a_reason(): void
    {
        $this->makeFarmer();
        $c = $this->paid();
        $this->assertEquals(500, Farmer::find('F001')->total_paid);
        $admin = $this->actingAsStaff('admin');

        $this->post('/admin/contributions/void', ['id' => $c->id])->assertSessionHasErrors('reason');
        $this->post('/admin/contributions/void', ['id' => $c->id, 'reason' => 'Wrong amount; replaced by C101'])->assertRedirect();

        $c->refresh();
        $this->assertSame('Voided', $c->status);
        $this->assertSame('Wrong amount; replaced by C101', $c->void_reason);
        $this->assertSame($admin->id, $c->voided_by);
        $this->assertNotNull($c->voided_at);
        $this->assertSame(1, Contribution::count()); // still on record
        $this->assertEquals(0, Farmer::find('F001')->total_paid);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Void Contribution']);

        // Voided receipts can't be edited back into a payment, and the public lookup leaves them out.
        $this->post('/admin/contributions/edit', ['id' => $c->id, 'contribution_date' => '2026-09-01', 'amount' => 500, 'status' => 'Paid'])
            ->assertSessionHasErrors('id');
        $this->assertSame('Voided', $c->fresh()->status);
        $this->assertSame([], $this->getJson('/farmer-detail?id=F001')->json('contributions'));

        // Its number is never handed out again.
        $this->get('/admin/contributions')->assertOk()->assertSee('Voided')->assertDontSee('value="C100"', false);
    }

    public function test_collectors_void_overdue_receipts_and_cannot_revive_voided_ones(): void
    {
        $this->makeFarmer();
        $c = Contribution::create(['receipt_no' => 'C200', 'farmer_id' => 'F001', 'contribution_date' => '2026-08-01', 'amount' => 300, 'status' => 'Overdue']);
        $this->actingAsStaff('collector');

        $this->post('/collector/overdue/void', ['id' => $c->id, 'reason' => 'Duplicate entry'])->assertRedirect();
        $this->assertSame('Voided', $c->fresh()->status);

        $this->post('/collector/contributions/update-status', ['id' => $c->id, 'status' => 'Paid']);
        $this->post('/collector/dashboard/update-status', ['id' => $c->id, 'status' => 'Paid']);
        $this->assertSame('Voided', $c->fresh()->status);
        $this->assertEquals(0, Farmer::find('F001')->total_paid);
    }

    public function test_a_farmer_with_receipts_is_never_deleted(): void
    {
        $this->makeFarmer();
        $this->paid('C300')->void('Test', null);
        $this->actingAsStaff('admin');

        $this->post('/admin/farmers/delete', ['farmer_id' => 'F001'])->assertRedirect('/admin/farmers?msg=keep_payments');
        $this->assertNotNull(Farmer::find('F001'));
        $this->assertSame(1, Contribution::count(), 'a voided receipt is kept too');
        $this->get('/admin/farmers?msg=keep_payments')->assertOk()->assertSee('this farmer has payment records');

        // Rejecting their approved registration afterwards is refused the same way.
        $reg = \App\Models\PendingRegistration::create(['farmer_id' => 'F001', 'name' => 'Juan Dela Cruz', 'irrigation_area' => 'IA-001',
            'contact' => '09170000000', 'review_status' => 'approved', 'membership_fee_paid' => 0]);
        $this->post('/admin/farmers/edit-history', ['reg_id' => $reg->id, 'review_status' => 'rejected'])
            ->assertRedirect('/admin/farmers?tab=history&msg=keep_payments');
        $this->assertSame('approved', $reg->fresh()->review_status);
        $this->assertNotNull(Farmer::find('F001'));
        $this->assertSame(1, Contribution::count());

        // Without receipts, both still work.
        $this->makeFarmer('F002');
        $this->post('/admin/farmers/delete', ['farmer_id' => 'F002'])->assertRedirect('/admin/farmers?msg=deleted');
        $this->assertNull(Farmer::find('F002'));
        $this->makeFarmer('F003');
        $reg3 = \App\Models\PendingRegistration::create(['farmer_id' => 'F003', 'name' => 'Ana', 'irrigation_area' => 'IA-001',
            'contact' => '09170000003', 'review_status' => 'approved', 'membership_fee_paid' => 0]);
        $this->post('/admin/farmers/edit-history', ['reg_id' => $reg3->id, 'review_status' => 'rejected'])
            ->assertRedirect('/admin/farmers?tab=history&msg=history_updated');
        $this->assertNull(Farmer::find('F003'));
        $this->assertSame('rejected', $reg3->fresh()->review_status);
    }

    public function test_reports_leave_voided_receipts_out_and_keep_inactive_farmers_money(): void
    {
        $this->makeFarmer('F001');
        $this->makeFarmer('F002', ['status' => 'Inactive']);
        Contribution::create(['receipt_no' => 'C1', 'farmer_id' => 'F001', 'contribution_date' => '2026-09-01', 'amount' => 500, 'status' => 'Paid']);
        Contribution::create(['receipt_no' => 'C2', 'farmer_id' => 'F002', 'contribution_date' => '2026-09-02', 'amount' => 200, 'status' => 'Paid']);
        Contribution::create(['receipt_no' => 'C3', 'farmer_id' => 'F001', 'contribution_date' => '2026-09-03', 'amount' => 900, 'status' => 'Paid'])->void('Typo', null);
        $this->actingAsStaff('admin');
        $period = ['format' => 'csv', 'date_from' => '2026-09-01', 'date_to' => '2026-09-30'];

        $csv = $this->post('/admin/reports/generate', ['report_id' => 'irrigation_summary'] + $period)->assertOk()->getContent();
        $row = collect(explode("\n", $csv))->map(fn ($l) => str_getcsv($l, ',', '"', ''))->first(fn ($r) => ($r[0] ?? '') === 'IA-001');
        $this->assertNotNull($row, $csv);
        // Area, active farmers, receipts, paid, pending, overdue, collection rate.
        $this->assertSame(['IA-001', '1', '2', '700.00', '0.00', '0.00', '100%'], array_slice($row, 0, 7));

        $csv = $this->post('/admin/reports/generate', ['report_id' => 'annual_financial'] + $period)->assertOk()->getContent();
        $row = collect(explode("\n", $csv))->map(fn ($l) => str_getcsv($l, ',', '"', ''))->first(fn ($r) => ($r[0] ?? '') === '2026-09');
        $this->assertNotNull($row, $csv);
        $this->assertSame('700.00', $row[1]);
        $this->assertSame('2', $row[4], 'the voided receipt is not counted');
    }

    public function test_deleting_audit_logs_leaves_a_record_of_who_did_it(): void
    {
        $admin = $this->actingAsStaff('admin');
        $a = AuditLog::create(['action' => 'One', 'module' => 'X', 'description' => 'd', 'performed_by' => $admin->id, 'created_at' => now()]);
        AuditLog::create(['action' => 'Two', 'module' => 'X', 'description' => 'd', 'performed_by' => $admin->id, 'created_at' => now()]);

        $this->post('/admin/audit/delete', ['ids' => 'a' . $a->id])->assertJson(['success' => true]);
        $this->assertNull(AuditLog::find($a->id));
        $this->assertSame('Deleted 1 selected log(s).', AuditLog::where('action', 'Delete Audit Logs')->value('description'));

        $this->post('/admin/audit/delete', ['ids' => 'nonsense'])->assertJson(['success' => false]);
        $this->assertSame(1, AuditLog::where('action', 'Delete Audit Logs')->count(), 'nothing deleted, nothing recorded');

        $this->post('/admin/audit/delete', ['ids' => 'all', 'source' => 'audit'])->assertJson(['success' => true]);
        $left = AuditLog::all();
        $this->assertCount(1, $left);
        $this->assertSame('Delete Audit Logs', $left[0]->action);
        $this->assertSame('Deleted all 2 action log(s).', $left[0]->description);
        $this->assertSame($admin->id, $left[0]->performed_by);
    }

    public function test_edits_record_old_and_new_values_in_the_audit_trail(): void
    {
        $this->makeFarmer('F001', ['contact' => '09170000000']);
        $this->actingAsStaff('admin');

        $this->post('/admin/farmers/edit', ['farmer_id' => 'F001', 'name' => 'Juan Dela Cruz', 'irrigation_area' => 'IA-001',
            'contact' => '09181111111', 'status' => 'Inactive']);
        $log = AuditLog::where('action', 'Edit Farmer')->latest('id')->value('description');
        $this->assertStringContainsString('contact: 09170000000 → 09181111111', $log);
        $this->assertStringContainsString('status: Active → Inactive', $log);
        $this->assertStringNotContainsString('name:', $log); // unchanged fields are left out

        $c = $this->paid('C300', 500);
        $this->post('/admin/contributions/edit', ['id' => $c->id, 'contribution_date' => '2026-09-01', 'amount' => 750, 'status' => 'Paid']);
        $this->assertStringContainsString('amount: 500.00 → 750', AuditLog::where('action', 'Update Contribution')->latest('id')->value('description'));

        $this->post('/admin/settings/save', ['org_name' => 'BFIA', 'default_rate' => 1600, 'grace_period' => 30, 'late_penalty' => 2,
            'fiscal_year' => 2026, 'login_attempts' => 5, 'session_timeout' => 60]);
        $this->assertStringContainsString('default_rate: (blank) → 1600', AuditLog::where('action', 'Update Settings')->latest('id')->value('description'));
    }

    public function test_private_public_lookup_needs_the_farmer_id_and_contact_digits(): void
    {
        $this->makeFarmer('F001', ['contact' => '0917-123-4567']);
        $this->getJson('/search?q=Juan')->assertJsonCount(1);
        $this->get('/privacy')->assertSee('Anyone using the homepage');

        SystemSetting::set('public_lookup', 'id_contact');
        SystemSetting::set('data_location', 'Singapore');
        $this->get('/')->assertSee('Last 4 digits of your contact number');
        $this->get('/privacy')->assertSee('last 4 digits of your contact number')->assertSee('(in Singapore)')
            ->assertDontSee('Anyone using the homepage');
        $this->getJson('/search?q=Juan')->assertJsonCount(0);

        $wrong = $this->getJson('/farmer-detail?id=F001&pin=0000')->json('error');
        $this->assertSame($wrong, $this->getJson('/farmer-detail?id=F999&pin=4567')->json('error')); // same answer, nothing to enumerate
        $this->assertNotNull($this->getJson('/farmer-detail?id=F001')->json('error'));
        $this->assertSame('F001', $this->getJson('/farmer-detail?id=F001&pin=4567')->json('farmer.farmer_id'));
    }

    public function test_sample_data_seeder_is_safe(): void
    {
        $this->seed(SampleDataSeeder::class);
        $this->assertSame(6, Farmer::count());
        $this->assertEquals(4100, Farmer::find('F001')->total_paid);

        $this->seed(SampleDataSeeder::class); // never mixes into a database that already has farmers
        $this->assertSame(6, Farmer::count());
    }
}
