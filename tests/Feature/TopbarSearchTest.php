<?php

namespace Tests\Feature;

use App\Models\Contribution;
use App\Models\PendingRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Topbar search dropdown on both sides (Admin\SearchController, Collector\SearchController).
class TopbarSearchTest extends TestCase
{
    use RefreshDatabase;

    private function seedRecords(): void
    {
        $this->makeFarmer('F001');
        $this->makeFarmer('F002', ['name' => 'Maria Santos']);
        $this->makeFarmer('F003', ['name' => 'Maria Inactive', 'status' => 'Inactive']);
        Contribution::create(['receipt_no' => 'C015', 'farmer_id' => 'F002', 'contribution_date' => '2026-09-01', 'amount' => 500, 'status' => 'Paid']);
        PendingRegistration::create(['farmer_id' => 'F004', 'name' => 'Maria Applicant', 'irrigation_area' => 'IA-001', 'contact' => '09170000004', 'address' => 'Barbaza',
            'status' => 'Active', 'review_status' => 'pending', 'submitted_at' => now()]);
    }

    private function group(string $url, string $label): array
    {
        $groups = collect($this->getJson($url)->assertOk()->json('groups'));
        return $groups->firstWhere('label', $label)['items'] ?? [];
    }

    public function test_collector_search_finds_farmers_and_receipts(): void
    {
        $this->seedRecords();
        $this->actingAsStaff('collector');

        $this->getJson('/collector/ajax/search?q=m')->assertExactJson(['groups' => [], 'all' => null]); // too short
        $this->getJson('/collector/ajax/search?q=%25%25')->assertExactJson(['groups' => [], 'all' => null]); // wildcards match literally

        $farmers = $this->group('/collector/ajax/search?q=maria', 'Farmers');
        $this->assertSame(['Maria Inactive', 'Maria Santos'], array_column($farmers, 'title'));
        $this->assertNull($farmers[0]['action']); // no Record button for an Inactive farmer
        $this->assertStringEndsWith('/collector/record?farmer_id=F002', $farmers[1]['action']['url']);
        $this->assertSame([], $this->group('/collector/ajax/search?q=maria', 'Pending registrations')); // admin only

        $receipt = $this->group('/collector/ajax/search?q=C015', 'Receipts')[0];
        $this->assertSame(['C015', 'Paid'], [$receipt['title'], $receipt['status']]);
        $this->assertStringContainsString('Maria Santos', $receipt['sub']);
        $this->assertStringEndsWith('/collector/contributions?search=C015', $receipt['url']);

        // "Record" opens the payment form with that farmer picked.
        $this->get('/collector/record?farmer_id=F002')->assertOk()->assertSee('value="F002"', false);
    }

    public function test_admin_search_also_finds_applications_awaiting_review(): void
    {
        $this->seedRecords();
        $this->actingAsStaff('admin');

        $farmers = $this->group('/admin/ajax/search?q=maria', 'Farmers');
        $this->assertStringEndsWith('/admin/farmers?search=F002', $farmers[1]['url']);
        $this->assertStringEndsWith('/admin/contributions?search=F003', $farmers[0]['action']['url']); // payments, even when Inactive

        $pending = $this->group('/admin/ajax/search?q=maria', 'Pending registrations');
        $this->assertSame('Maria Applicant', $pending[0]['title']);
        $this->assertStringEndsWith('/admin/farmers?tab=pending', $pending[0]['url']);

        $this->assertStringEndsWith('/admin/contributions?search=C015', $this->group('/admin/ajax/search?q=C015', 'Receipts')[0]['url']);
        $this->get('/admin/dashboard')->assertSee('id="topbarSearch"', false);
    }

    public function test_each_search_is_only_for_its_own_role(): void
    {
        $this->get('/collector/ajax/search?q=Juan')->assertRedirect();
        $this->get('/admin/ajax/search?q=Juan')->assertRedirect();

        $this->actingAsStaff('admin');
        $this->get('/collector/ajax/search?q=Juan')->assertRedirect();

        $this->actingAsStaff('collector');
        $this->get('/admin/ajax/search?q=Juan')->assertRedirect();
    }
}
