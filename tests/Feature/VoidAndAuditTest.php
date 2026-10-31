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
