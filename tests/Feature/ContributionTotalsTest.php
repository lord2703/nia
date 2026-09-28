<?php

namespace Tests\Feature;

use App\Mail\PaymentReceived;
use App\Models\Contribution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

// farmers.total_paid is maintained by App\Observers\ContributionObserver for every page that changes contributions.
class ContributionTotalsTest extends TestCase
{
    use RefreshDatabase;

    private function contribution(array $overrides = []): Contribution
    {
        return Contribution::create($overrides + [
            'receipt_no'        => 'C' . random_int(100, 999),
            'farmer_id'         => 'F001',
            'contribution_date' => '2026-09-01',
            'amount'            => 500,
            'status'            => 'Paid',
        ]);
    }

    public function test_total_paid_follows_create_update_and_delete(): void
    {
        Mail::fake();
        $farmer = $this->makeFarmer();

        $c = $this->contribution();
        $this->assertEquals(500, $farmer->fresh()->total_paid);

        $c->update(['amount' => 650]);
        $this->assertEquals(650, $farmer->fresh()->total_paid);

        $c->update(['status' => 'Pending']);
        $this->assertEquals(0, $farmer->fresh()->total_paid);

        $c->update(['status' => 'Paid']);
        $c->delete();
        $this->assertEquals(0, $farmer->fresh()->total_paid);
    }

    public function test_payment_email_is_sent_only_when_status_becomes_paid(): void
    {
        Mail::fake();
        $this->makeFarmer();

        $c = $this->contribution(['status' => 'Pending']);
        Mail::assertNothingSent();

        $c->update(['status' => 'Paid']);
        $c->update(['remarks' => 'edited']);
        Mail::assertSent(PaymentReceived::class, 1);
    }

    public function test_overdue_mark_paid_adds_the_amount_once(): void
    {
        Mail::fake();
        $farmer = $this->makeFarmer();
        $c = $this->contribution(['status' => 'Overdue', 'amount' => 300]);
        $this->actingAsStaff('collector');

        // The old form also posted farmer_id/amount; they must not be counted a second time.
        $this->post('/collector/overdue/mark-paid', ['id' => $c->id, 'payment_method' => 'Cash', 'farmer_id' => 'F001', 'amount' => 300])
            ->assertRedirect();

        $this->assertEquals('Paid', $c->fresh()->status);
        $this->assertEquals(300, $farmer->fresh()->total_paid);
    }

    public function test_admin_add_contribution_is_validated(): void
    {
        $this->actingAsStaff('admin');

        $this->post('/admin/contributions/add', ['receipt_no' => 'C500', 'amount' => 100, 'status' => 'Paid', 'contribution_date' => '2026-09-01'])
            ->assertSessionHasErrors('farmer_id');
        $this->assertSame(0, Contribution::count());
    }
}
