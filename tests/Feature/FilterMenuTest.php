<?php

namespace Tests\Feature;

use App\Models\Contribution;
use App\Models\IrrigationArea;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// The toolbar drop-downs (partials/filter-menu and partials/date-menu).
class FilterMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_list_page_has_its_filters_as_drop_downs(): void
    {
        $pages = [
            'admin' => ['farmers' => ['Status'], 'contributions' => ['Status', 'Date Range'], 'audit' => ['Date Range', 'Module']],
            'collector' => ['farmers' => ['Status'], 'contributions' => ['Status', 'Season', 'Date Range'],
                'receipts' => ['Status', 'Date Range'], 'overdue' => ['Area', 'Date Range']],
        ];
        foreach ($pages as $role => $list) {
            $this->actingAsStaff($role);
            foreach ($list as $page => $filters) {
                $response = $this->get("/{$role}/{$page}")->assertOk();
                foreach ($filters as $name) {
                    $response->assertSee('data-name="' . $name . '"', false);
                }
            }
        }
    }

    public function test_the_button_shows_the_picked_value(): void
    {
        $this->actingAsStaff('collector');

        $this->get('/collector/contributions?status=Pending')->assertOk()->assertSee('Status: Pending');
        $this->get('/collector/contributions?status=' . urlencode('<script>alert(1)</script>'))->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_every_status_in_the_admin_contributions_menu_filters_the_list(): void
    {
        $this->makeFarmer('F001');
        $statuses = ['C011' => 'Paid', 'C012' => 'Pending', 'C013' => 'Overdue', 'C014' => 'Voided'];
        foreach ($statuses as $receipt => $status) {
            Contribution::create(['receipt_no' => $receipt, 'farmer_id' => 'F001', 'contribution_date' => '2026-09-01', 'amount' => 100, 'status' => $status]);
        }
        $this->actingAsStaff('admin');

        foreach ($statuses as $receipt => $status) {
            $response = $this->get('/admin/contributions?status=' . $status)->assertOk()->assertSee('Status: ' . $status);
            $this->assertSame([$receipt], $response->viewData('contributions')->pluck('receipt_no')->all());
        }
    }

    public function test_overdue_lists_every_active_area_and_filters_by_it(): void
    {
        IrrigationArea::query()->delete();
        IrrigationArea::create(['area_code' => '001', 'area_name' => 'North', 'location' => 'Barbaza', 'status' => 'active']);
        IrrigationArea::create(['area_code' => '002', 'area_name' => 'South', 'location' => 'Barbaza', 'status' => 'active']);
        IrrigationArea::create(['area_code' => '003', 'area_name' => 'Closed', 'location' => 'Barbaza', 'status' => 'inactive']);
        $this->makeFarmer('F001', ['irrigation_area' => '001']);
        Contribution::create(['receipt_no' => 'C010', 'farmer_id' => 'F001', 'contribution_date' => '2026-09-01', 'amount' => 100, 'status' => 'Overdue']);
        $this->actingAsStaff('collector');

        $this->get('/collector/overdue')->assertOk()->assertSee('001 – North')->assertSee('002 – South')->assertDontSee('003 – Closed')->assertSee('C010');
        $this->get('/collector/overdue?area=002')->assertOk()->assertSee('Area: 002 – South')->assertDontSee('C010');
    }
}
