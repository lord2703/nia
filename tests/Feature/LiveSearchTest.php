<?php

namespace Tests\Feature;

use App\Models\Contribution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Lists sent a page at a time search on the server, so a match on a later page is still found.
class LiveSearchTest extends TestCase
{
    use RefreshDatabase;

    private function manyFarmers(): void
    {
        foreach (range(1, 20) as $i) {
            $this->makeFarmer(sprintf('F%03d', $i), ['name' => 'Farmer Number ' . $i]);
        }
        $this->makeFarmer('F050', ['name' => 'Zenaida Last Page', 'irrigation_area' => 'IA-001']);
    }

    private function manyContributions(): void
    {
        foreach (range(1, 20) as $i) {
            Contribution::create(['receipt_no' => sprintf('C%03d', $i), 'farmer_id' => sprintf('F%03d', $i), 'contribution_date' => '2026-01-15',
                'amount' => 100, 'status' => 'Paid', 'payment_method' => 'Cash', 'cropping_season' => 'Wet Season']);
        }
        Contribution::create(['receipt_no' => 'C050', 'farmer_id' => 'F050', 'contribution_date' => '2025-06-01',
            'amount' => 100, 'status' => 'Paid', 'payment_method' => 'Cash', 'cropping_season' => 'Wet Season']);
        // Recorded long ago, so the newest-first lists put it on the last page.
        \Illuminate\Support\Facades\DB::table('contributions')->where('receipt_no', 'C050')->update(['created_at' => '2025-06-01 08:00:00']);
    }

    public function test_rows_saved_in_the_same_second_keep_one_order_across_pages(): void
    {
        $this->manyFarmers();
        $this->manyContributions();
        \Illuminate\Support\Facades\DB::table('contributions')->update(['created_at' => '2026-01-15 08:00:00']);
        $this->actingAsStaff('collector');

        foreach (['/collector/contributions', '/collector/receipts'] as $list) {
            $seen = [];
            foreach ([1, 2] as $page) {
                preg_match_all('/C0\d\d/', $this->get("$list?page=$page")->assertOk()->getContent(), $m);
                $seen = array_merge($seen, array_unique($m[0]));
            }
            sort($seen);
            $this->assertSame(['C001', 'C002', 'C003', 'C004', 'C005', 'C006', 'C007', 'C008', 'C009', 'C010', 'C011', 'C012', 'C013', 'C014',
                'C015', 'C016', 'C017', 'C018', 'C019', 'C020', 'C050'], $seen, "$list shows every receipt exactly once across its pages");
        }
    }

    public function test_collector_farmers_finds_a_match_beyond_the_first_page(): void
    {
        $this->manyFarmers();
        $this->actingAsStaff('collector');

        $this->get('/collector/farmers')->assertOk()->assertDontSee('Zenaida Last Page');
        $this->get('/collector/farmers?search=zenaida')->assertOk()->assertSee('Zenaida Last Page')->assertDontSee('Farmer Number 1');
        $this->get('/collector/farmers?search=F050')->assertOk()->assertSee('Zenaida Last Page');
        $this->get('/collector/farmers?search=' . urlencode('Zenaida'))->assertSee('value="Zenaida"', false);
    }

    public function test_collector_farmers_treats_wildcards_as_plain_text(): void
    {
        $this->manyFarmers();
        $this->actingAsStaff('collector');

        $this->get('/collector/farmers?search=' . urlencode('%'))->assertOk()->assertDontSee('Zenaida Last Page');
        $this->get('/collector/farmers?search=' . urlencode('_'))->assertOk()->assertDontSee('Farmer Number 2');
    }

    public function test_contribution_and_receipt_lists_find_a_match_beyond_the_first_page(): void
    {
        $this->manyFarmers();
        $this->manyContributions();

        $this->actingAsStaff('collector');
        foreach (['/collector/contributions', '/collector/receipts'] as $page) {
            $this->get($page)->assertOk()->assertDontSee('Zenaida Last Page');
            $this->get($page . '?search=zenaida')->assertOk()->assertSee('Zenaida Last Page');
            $this->get($page . '?from=2025-01-01&to=2025-12-31')->assertOk()->assertSee('Zenaida Last Page');
        }

        $this->actingAsStaff('admin');
        // The Add Contribution pop-up lists every farmer, so the receipt number shows which rows are in the table.
        $this->get('/admin/contributions')->assertOk()->assertDontSee('C050');
        $this->get('/admin/contributions?search=zenaida')->assertOk()->assertSee('C050');
    }

    public function test_pages_mark_their_search_field_and_results(): void
    {
        $this->makeFarmer();

        $this->actingAsStaff('collector');
        foreach (['/collector/contributions', '/collector/receipts', '/collector/farmers'] as $page) {
            $this->get($page)->assertOk()->assertSee('data-live-search="search"', false)->assertSee('data-live-results', false)
                ->assertSee('js/shared/live-search.js', false);
        }

        $this->actingAsStaff('admin');
        $this->get('/admin/contributions')->assertOk()->assertSee('data-live-search="search"', false)->assertSee('data-live-results', false)
            ->assertDontSee('press Enter')->assertSee('js/shared/live-search.js', false);
    }
}
