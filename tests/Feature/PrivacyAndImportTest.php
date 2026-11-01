<?php

namespace Tests\Feature;

use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\PendingRegistration;
use App\Mail\PaymentReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PrivacyAndImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_privacy_page_and_consent_is_required_and_recorded(): void
    {
        $this->makeFarmer();
        $this->get('/privacy')->assertOk()->assertSee('Data Privacy Act of 2012')->assertSee('Terms of Use');
        $this->get('/')->assertSee('/privacy');

        $form = ['name' => 'Pedro Penduko', 'irrigation_area' => 'IA-001', 'contact' => '0918', 'date_of_birth' => '1980-05-05', 'address' => 'Barbaza', 'tenurial_status' => ['Tag-iya']];
        $this->post('/farmer/register', $form)->assertSessionHasErrors('privacy_consent');
        $this->post('/farmer/register', $form + ['privacy_consent' => '1'])->assertSessionHasNoErrors();

        $reg = PendingRegistration::where('name', 'Pedro Penduko')->firstOrFail();
        $this->assertNotNull($reg->privacy_consent_at);

        $this->actingAsStaff('admin');
        $this->post('/admin/farmers/approve', ['reg_id' => $reg->id]);
        $this->assertNotNull(Farmer::find($reg->farmer_id)->privacy_consent_at);
    }

    public function test_public_lookup_only_returns_the_fields_it_shows(): void
    {
        $this->makeFarmer();
        Contribution::create(['receipt_no' => 'C010', 'farmer_id' => 'F001', 'contribution_date' => '2026-09-01',
            'amount' => 100, 'status' => 'Paid', 'remarks' => 'internal note', 'payment_method' => 'Cash']);

        $json = $this->getJson('/farmer-detail?id=F001')->assertOk()->json();
        $this->assertSame(['receipt_no', 'contribution_date', 'cropping_season', 'amount', 'status'], array_keys($json['contributions'][0]));
        $this->assertArrayNotHasKey('contact', $json['farmer']);
    }

    private function csv(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('import.csv', $content);
    }

    public function test_farmer_import_checks_every_row_and_saves_all_or_nothing(): void
    {
        $this->makeFarmer();
        $this->actingAsStaff('admin');

        // Row 3 has a bad area and row 4 repeats the farmer already in the database: nothing is saved.
        $bad = "\xEF\xBB\xBFName,Irrigation Area,Contact,Farm Size\n"
             . "Ana Reyes,IA-001,0917111,1.5\n"
             . "Ben Cruz,IA-999,0917222,\n"
             . "juan dela cruz,IA-001,0917333,\n";
        $this->post('/admin/import/farmers', ['file' => $this->csv($bad), 'mode' => 'import'])->assertRedirect('/admin/farmers');
        $result = session('import_result');
        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('Row 3', implode(' ', $result['errors']));
        $this->assertStringContainsString('Row 4', implode(' ', $result['errors']));
        $this->assertSame(1, Farmer::count());

        $good = "name,irrigation_area,contact,date_of_birth,membership_fee_paid,receipt_no,farmer_id\n"
              . "Ana Reyes,IA-001,0917111,03/15/1970,100,C050,\n"
              . "Ben Cruz,IA-001,0917222,,,,F010\n";
        $this->post('/admin/import/farmers', ['file' => $this->csv($good), 'mode' => 'check']);
        $this->assertTrue(session('import_result')['ok']);
        $this->assertSame(1, Farmer::count());

        $this->post('/admin/import/farmers', ['file' => $this->csv($good), 'mode' => 'import']);
        $this->assertTrue(session('import_result')['ok']);
        $this->assertSame(3, Farmer::count());
        $this->assertDatabaseHas('farmers', ['farmer_id' => 'F010', 'name' => 'Ben Cruz']);
        // F010 was saved first, so Ana gets the next free ID after it.
        $this->assertDatabaseHas('farmers', ['farmer_id' => 'F011', 'name' => 'Ana Reyes', 'date_of_birth' => '1970-03-15', 'total_paid' => 100]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Import CSV']);
    }

    public function test_contribution_import_updates_totals_without_emailing_farmers(): void
    {
        Mail::fake();
        $this->makeFarmer();
        $this->actingAsStaff('admin');

        $csv = "receipt_no,farmer_id,contribution_date,amount,status,cropping_season\n"
             . "C101,F001,2025-06-01,500,Paid,Wet Season\n"
             . "C102,F001,2025-11-01,300,Pending,Dry Season\n"
             . "C101,F001,2025-12-01,300,Paid,\n";
        $this->post('/admin/import/contributions', ['file' => $this->csv($csv), 'mode' => 'import']);
        $this->assertFalse(session('import_result')['ok']);
        $this->assertStringContainsString('also used on row 2', implode(' ', session('import_result')['errors']));

        $csv = implode("\n", array_slice(explode("\n", $csv), 0, 3)) . "\n";
        $this->post('/admin/import/contributions', ['file' => $this->csv($csv), 'mode' => 'import']);
        $this->assertTrue(session('import_result')['ok']);
        $this->assertSame(2, Contribution::count());
        $this->assertEquals(500, Farmer::find('F001')->total_paid);
        Mail::assertNotSent(PaymentReceived::class);

        $this->get('/admin/import/contributions/template')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_personal_data_record_shows_everything_and_is_logged(): void
    {
        $this->makeFarmer('F001', ['birthplace' => 'Iloilo']);
        Contribution::create(['receipt_no' => 'C010', 'farmer_id' => 'F001', 'contribution_date' => '2026-09-01', 'amount' => 100, 'status' => 'Paid']);
        $this->actingAsStaff('admin');

        $this->get('/admin/farmers/data-record?farmer_id=F001')->assertOk()
            ->assertSee('Personal Data Record')->assertSee('Iloilo')->assertSee('C010');
        $this->assertDatabaseHas('audit_logs', ['action' => 'Export Farmer Data']);
        $this->get('/admin/farmers/data-record?farmer_id=NOPE')->assertNotFound();
    }
}
