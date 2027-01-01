<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Farmer;
use App\Models\PendingRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

// The three registration forms follow BFIA's one paper membership form, and everything on it is kept.
class PaperFormTest extends TestCase
{
    use RefreshDatabase;

    private const LAND = [
        ['ia_name' => 'Capoyuan IA', 'sector_no' => 'S-2', 'turnout_no' => 'T-7', 'lot_no' => '114', 'area' => '1.5', 'irrigated' => '1', 'not_irrigated' => '0.5', 'reason' => 'Mataas'],
        ['lot_no' => '', 'area' => ''],
        ['lot_no' => '220', 'area' => '2'],
    ];

    private function form(array $extra = []): array
    {
        return $extra + [
            'name' => 'Pedro Penduko', 'date_of_birth' => '1980-05-05', 'birthplace' => 'Barbaza', 'address' => 'Barbaza, Antique',
            'contact' => '09181234567', 'irrigation_area' => 'IA-001', 'tenurial_status' => ['Tag-iya'], 'privacy_consent' => '1',
            'position_in_ia' => 'Treasurer', 'other_livelihood' => 'Tindahan', 'civil_status' => 'Married', 'spouse_name' => 'Maria',
            'spouse_age' => '41', 'sahi_aktwal' => '1', 'land_parcels' => self::LAND,
        ];
    }

    private function assertAllSaved($record): void
    {
        $this->assertSame('Treasurer', $record->position_in_ia);
        $this->assertSame('Tindahan', $record->other_livelihood);
        $this->assertSame(41, (int) $record->spouse_age);
        $this->assertTrue($record->sahi_aktwal);
        $this->assertFalse($record->sahi_ginasuhulan);
        $this->assertCount(2, $record->land_parcels, 'the empty row is dropped');
        $this->assertSame('114', $record->land_parcels[0]['lot_no']);
        $this->assertSame('220', $record->land_parcels[1]['lot_no']);
    }

    public function test_all_three_forms_show_the_paper_forms_wording(): void
    {
        $this->makeFarmer();
        $pages = ['/farmer/register' => null, '/admin/farmers/register' => 'admin', '/collector/farmers/register' => 'collector'];

        foreach ($pages as $page => $role) {
            if ($role) {
                $this->actingAsStaff($role);
            }
            $response = $this->get($page)->assertOk();
            foreach ([
                'APLIKASYON SA PAGPAMIEMBRO', 'Pirma sang Aplikante/Mangunguma', 'Posisyon sa IA', 'Palangitan-an magluwas sa pagpanguma',
                'Listahan sang duta nga gina-uma', 'Turn-out No. nga Ginakuhaan sang Tubig', 'Rason ngaa indi mairigahan',
                'Sahi sang Pagpanguma', 'Aktwal nga nagapanguma', 'May ginasuhulan', 'Others (specify):', 'Membership Fee Payment',
                'Ginrekomenda ni:', 'Chairman, Membership, Education and Training Committee', 'gina-aprobahan sang Hunta Direkta',
                'KASUGTANAN SA PAGPAMIEMBRO', 'may asawa o bana/soltero o dalaga', 'Irrigation System. Ako nakapamati na sang mga paathag',
                'Bilang matuod nga miembro', 'gin-aprobahan sang General Assembly', 'Sense of Ownership and Belongingness',
                'sap ag-implementar sang Cropping Calendar', 'Water Delivery and Distribution (WDD)', 'ginpasar sang NIA kag IA',
                'sa sin inga adlaw', 'Aplikante/Mangunguma', 'Upod ang akon pahanugot:', 'Bana/Asawa', 'Saksi/Tag-iya',
            ] as $text) {
                $response->assertSee($text, false);
            }
            $response->assertDontSee('BFIA Representative')->assertDontSee('ginpasar sang BFIA')
                ->assertDontSee('Nagapasakop ako sa mga polisiya');
        }
    }

    public function test_public_application_keeps_everything_and_approval_carries_it_over(): void
    {
        $this->makeFarmer();
        $this->post('/farmer/register', $this->form())->assertSessionHasNoErrors();
        $reg = PendingRegistration::where('name', 'Pedro Penduko')->firstOrFail();
        $this->assertAllSaved($reg);

        $this->actingAsStaff('admin');
        $this->post('/admin/farmers/approve', ['reg_id' => $reg->id])->assertRedirect();
        $this->assertAllSaved(Farmer::where('name', 'Pedro Penduko')->firstOrFail());
    }

    public function test_collector_and_admin_forms_keep_everything(): void
    {
        $this->makeFarmer();

        $this->actingAsStaff('collector');
        $this->post('/collector/farmers/add', $this->form())->assertSessionHasNoErrors();
        $this->assertAllSaved(PendingRegistration::where('name', 'Pedro Penduko')->firstOrFail());

        $this->actingAsStaff('admin');
        $this->post('/admin/farmers/add', $this->form(['name' => 'Ana Admin']))->assertSessionHasNoErrors();
        $this->assertAllSaved(Farmer::where('name', 'Ana Admin')->firstOrFail());
    }

    public function test_the_blanks_in_the_application_can_be_filled_in_and_edited(): void
    {
        $this->makeFarmer();
        $blanks = ['association_name' => 'Capoyuan', 'applicant_signature' => 'Pedro Penduko', 'recommended_by' => 'Ana Reyes', 'board_meeting_date' => '2026-12-05',
            'agreement_date' => '2026-12-06', 'agreement_town' => 'Barbaza', 'irrigation_system' => 'Dalanas', 'spouse_signature' => 'Maria Penduko', 'witness_signature' => 'Jose Cruz'];

        $this->get('/farmer/register')->assertSee('name="association_name"', false)->assertSee('name="applicant_signature"', false)
            ->assertSee('name="recommended_by"', false)->assertSee('name="board_meeting_date"', false)->assertSee('name="agreement_date"', false)
            ->assertSee('name="irrigation_system"', false)->assertSee('name="witness_signature"', false)->assertSee('Petsa ng Kapanganakan');
        $this->post('/farmer/register', $this->form($blanks))->assertSessionHasNoErrors();
        $reg = PendingRegistration::where('name', 'Pedro Penduko')->firstOrFail();
        $this->assertSame($blanks, $reg->only(array_keys($blanks)));

        $this->actingAsStaff('admin');
        $this->post('/admin/farmers/approve', ['reg_id' => $reg->id])->assertRedirect();
        $this->assertSame($blanks, Farmer::find($reg->farmer_id)->only(array_keys($blanks)));

        $this->post('/admin/farmers/add', $this->form(['name' => 'Ana Admin'] + $blanks))->assertSessionHasNoErrors();
        $farmer = Farmer::where('name', 'Ana Admin')->firstOrFail();
        $this->assertSame($blanks, $farmer->only(array_keys($blanks)));

        $this->post('/admin/farmers/edit', ['farmer_id' => $farmer->farmer_id, 'name' => 'Ana Admin', 'irrigation_area' => 'IA-001', 'contact' => '0917',
            'status' => 'Active', 'recommended_by' => 'Ben Cruz', 'board_meeting_date' => ''])->assertSessionHasNoErrors();
        $farmer->refresh();
        $this->assertSame(['Capoyuan', 'Ben Cruz', null], [$farmer->association_name, $farmer->recommended_by, $farmer->board_meeting_date]);

        $this->post('/farmer/register', $this->form(['board_meeting_date' => 'soon']))->assertSessionHasErrors('board_meeting_date');
    }

    public function test_admin_can_open_the_paper_form_of_farmers_and_registrations(): void
    {
        $this->makeFarmer();
        $this->actingAsStaff('admin');

        foreach (['/admin/farmers', '/admin/farmers?tab=pending'] as $page) {
            $this->get($page)->assertOk()->assertSee('id="agreementTemplate"', false)->assertSee('KASUGTANAN SA PAGPAMIEMBRO')
                ->assertSee("farmersShowTab('viewFarmerModal', 'paper')", false)->assertSee("farmersPrintPaper('viewRegFormModal')", false);
        }
    }

    public function test_farm_size_comes_from_the_table_only_when_left_empty(): void
    {
        $this->makeFarmer();
        $this->actingAsStaff('admin');

        $this->post('/admin/farmers/add', $this->form(['name' => 'From Table']))->assertSessionHasNoErrors();
        $this->assertEquals(3.5, Farmer::where('name', 'From Table')->first()->farm_size);

        $this->post('/admin/farmers/add', $this->form(['name' => 'Typed Size', 'farm_size' => '9']))->assertSessionHasNoErrors();
        $this->assertEquals(9, Farmer::where('name', 'Typed Size')->first()->farm_size);
    }

    public function test_receipt_number_is_only_used_by_a_payment(): void
    {
        $this->makeFarmer();

        $this->post('/farmer/register', $this->form(['name' => 'No Fee', 'receipt_no' => 'C777']))->assertSessionHasNoErrors();
        $this->assertNull(PendingRegistration::where('name', 'No Fee')->first()->receipt_no);
        $this->assertSame('C001', \App\Helpers\ReceiptHelper::peekNext(), 'no number was used up');

        $this->post('/farmer/register', $this->form(['name' => 'Paid Fee', 'membership_fee_paid' => '100', 'receipt_no' => 'C777']))->assertSessionHasNoErrors();
        $this->assertSame('C001', PendingRegistration::where('name', 'Paid Fee')->first()->receipt_no, 'a typed number is ignored');
        $this->assertSame('C002', \App\Helpers\ReceiptHelper::peekNext());

        $this->actingAsStaff('admin');
        $this->post('/admin/farmers/add', $this->form(['name' => 'Admin Paid', 'membership_fee_paid' => '50']))->assertSessionHasNoErrors();
        $farmer = Farmer::where('name', 'Admin Paid')->first();
        $this->assertSame('C002', $farmer->receipt_no);
        $this->assertEquals(50, $farmer->total_paid);
        $this->post('/admin/farmers/add', $this->form(['name' => 'Admin No Fee']))->assertSessionHasNoErrors();
        $this->assertNull(Farmer::where('name', 'Admin No Fee')->first()->receipt_no);
        $this->assertSame('C003', \App\Helpers\ReceiptHelper::peekNext());
    }

    public function test_land_table_is_checked(): void
    {
        $this->makeFarmer();

        $this->from('/farmer/register')->post('/farmer/register', $this->form(['land_parcels' => [['area' => 'abc']]]))
            ->assertSessionHasErrors(['land_parcels.0.area' => 'The land sizes must be numbers.']);
        $this->from('/farmer/register')->post('/farmer/register', $this->form(['land_parcels' => [['area' => '-1']]]))
            ->assertSessionHasErrors('land_parcels.0.area');
        $this->from('/farmer/register')->post('/farmer/register', $this->form(['land_parcels' => array_fill(0, 5, ['lot_no' => '1'])]))
            ->assertSessionHasErrors('land_parcels');
        $this->from('/farmer/register')->post('/farmer/register', $this->form(['land_parcels' => [['lot_no' => ['nested']]]]))
            ->assertSessionHasErrors('land_parcels.0.lot_no');
        $this->assertSame(0, PendingRegistration::count());

        // A column the table doesn't have is simply not kept.
        $this->post('/farmer/register', $this->form(['land_parcels' => [['lot_no' => '5', 'is_admin' => 'yes']]]))->assertSessionHasNoErrors();
        $this->assertSame([['lot_no' => '5']], PendingRegistration::first()->land_parcels);

        // Other fields still refuse lists of rows.
        $this->post('/farmer/register', $this->form(['tenurial_status' => [['Tag-iya']]]))->assertStatus(400);
        $this->post('/farmer/register', $this->form(['name' => ['x']]))->assertStatus(400);
    }

    public function test_the_size_that_cannot_be_irrigated_is_worked_out(): void
    {
        $this->makeFarmer();
        $send = fn (array $row) => $this->from('/farmer/register')->post('/farmer/register', $this->form(['land_parcels' => [$row]]));

        $send(['area' => '2.3', 'irrigated' => '1.1', 'not_irrigated' => '99'])->assertSessionHasNoErrors();
        $this->assertSame('1.2', PendingRegistration::latest('id')->first()->land_parcels[0]['not_irrigated'], 'a typed size is ignored');
        $send(['area' => '200', 'irrigated' => '200'])->assertSessionHasNoErrors();
        $this->assertSame('0', PendingRegistration::latest('id')->first()->land_parcels[0]['not_irrigated']);
        $send(['area' => '2'])->assertSessionHasNoErrors();
        $this->assertSame([['area' => '2']], PendingRegistration::latest('id')->first()->land_parcels);
        $send(['area' => '1', 'irrigated' => '2'])->assertSessionHasErrors('land_parcels.0.irrigated');
    }

    public function test_code_in_the_land_table_shows_as_text(): void
    {
        $this->makeFarmer('F001', ['land_parcels' => [['lot_no' => '<script>alert(1)</script>']]]);
        $this->actingAsStaff('admin');

        $this->get('/admin/farmers')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_edit_farmer_saves_the_new_fields_and_can_clear_them(): void
    {
        $this->makeFarmer();
        $this->actingAsStaff('admin');
        $form = ['farmer_id' => 'F001', 'name' => 'Juan', 'irrigation_area' => 'IA-001', 'contact' => '0917', 'status' => 'Active', 'civil_status' => 'Married'];

        $this->post('/admin/farmers/edit', $form + [
            'position_in_ia' => 'Member', 'other_livelihood' => 'Pangisda', 'spouse_age' => '30', 'sahi_ginasuhulan' => '1',
            'land_parcels' => [['lot_no' => '9', 'area' => '1']],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('audit_logs', ['action' => 'Edit Farmer']);
        $this->assertStringContainsString('land_parcels: changed', AuditLog::latest('id')->first()->description);
        $farmer = Farmer::find('F001');
        $this->assertSame('Member', $farmer->position_in_ia);
        $this->assertTrue($farmer->sahi_ginasuhulan);
        $this->assertSame('9', $farmer->land_parcels[0]['lot_no']);

        // Saving the same table again is not a change; clearing it is.
        $this->post('/admin/farmers/edit', $form + [
            'position_in_ia' => 'Member', 'other_livelihood' => 'Pangisda', 'spouse_age' => '30', 'sahi_ginasuhulan' => '1',
            'land_parcels' => [['lot_no' => '9', 'area' => '1']],
        ])->assertRedirect();
        $this->assertStringNotContainsString('land_parcels', AuditLog::latest('id')->first()->description);

        $this->post('/admin/farmers/edit', $form + ['civil_status' => 'Single', 'land_parcels' => [['lot_no' => '']]])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertStringContainsString('land_parcels: changed', AuditLog::latest('id')->first()->description);
        $farmer->refresh();
        $this->assertNull($farmer->land_parcels);
        $this->assertFalse($farmer->sahi_ginasuhulan);
    }

    public function test_edit_farmer_keeps_total_paid_equal_to_receipts_plus_fee(): void
    {
        $this->makeFarmer('F001', ['total_paid' => 0]);
        \App\Models\Contribution::create(['receipt_no' => 'C100', 'farmer_id' => 'F001', 'contribution_date' => '2026-09-01', 'amount' => 300, 'status' => 'Paid']);
        $this->actingAsStaff('admin');
        $form = ['farmer_id' => 'F001', 'name' => 'Juan', 'irrigation_area' => 'IA-001', 'contact' => '09170000000', 'status' => 'Active'];

        // A typed total is ignored; adding a fee adds it.
        $this->post('/admin/farmers/edit', $form + ['total_paid' => '99999', 'membership_fee_paid' => '499.97'])->assertRedirect();
        $this->assertEquals(799.97, Farmer::find('F001')->total_paid);
        $this->assertStringContainsString('total_paid: 300.00 → 799.97', AuditLog::latest('id')->first()->description);

        // Saving again with the same fee, or with no total at all, changes nothing.
        $this->post('/admin/farmers/edit', $form + ['membership_fee_paid' => '499.97'])->assertRedirect();
        $this->post('/admin/farmers/edit', $form + ['total_paid' => '', 'membership_fee_paid' => '499.97'])->assertRedirect();
        $this->assertEquals(799.97, Farmer::find('F001')->total_paid);

        // Correcting or clearing the fee moves the total by the difference.
        $this->post('/admin/farmers/edit', $form + ['membership_fee_paid' => '500'])->assertRedirect();
        $this->assertEquals(800, Farmer::find('F001')->total_paid);
        $this->post('/admin/farmers/edit', $form + ['membership_fee_paid' => ''])->assertRedirect();
        $this->assertEquals(300, Farmer::find('F001')->total_paid);
    }

    public function test_privacy_notice_includes_the_new_details(): void
    {
        $this->get('/privacy')->assertSee('other sources of livelihood')->assertSee('how much can be irrigated');
    }

    public function test_csv_import_still_works_without_the_land_table(): void
    {
        $this->makeFarmer();
        $this->actingAsStaff('admin');
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, "name,irrigation_area,contact,position_in_ia,sahi_aktwal\nAna Reyes,IA-001,0917111,Member,1\nBen Cruz,IA-001,0917222,,\n");

        $this->post('/admin/import/farmers', ['file' => new UploadedFile($path, 'farmers.csv', 'text/csv', null, true), 'mode' => 'import']);

        $this->assertTrue(session('import_result')['ok'], implode(' ', session('import_result')['errors'] ?? []));
        $this->assertSame('Member', Farmer::where('name', 'Ana Reyes')->first()->position_in_ia);
        $this->assertTrue(Farmer::where('name', 'Ana Reyes')->first()->sahi_aktwal);
        $this->assertNotContains('land_parcels', \App\Imports\FarmerImport::columns());
    }
}
