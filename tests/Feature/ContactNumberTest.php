<?php

namespace Tests\Feature;

use App\Models\Farmer;
use App\Models\PendingRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

// A contact number is digits only, on every way in: the three registration forms, Edit Farmer and the CSV import.
class ContactNumberTest extends TestCase
{
    use RefreshDatabase;

    private const NOT_NUMBERS = ['klklilj', '0917-123-4567', '+639171234567', '0917 123 4567', "09171234567\n1", '٠٩١٧'];

    private function form(array $extra = []): array
    {
        return $extra + [
            'name' => 'Pedro Penduko', 'date_of_birth' => '1980-05-05', 'birthplace' => 'Barbaza', 'address' => 'Barbaza, Antique',
            'contact' => '09181234567', 'irrigation_area' => 'IA-001', 'tenurial_status' => ['Tag-iya'], 'privacy_consent' => '1',
        ];
    }

    private function assertOnlyNumbersAccepted(string $page, string $action): void
    {
        foreach (self::NOT_NUMBERS as $contact) {
            $this->from($page)->post($action, $this->form(['contact' => $contact]))->assertRedirect($page)
                ->assertSessionHasErrors(['contact' => 'The contact number must contain numbers only.']);
        }

        $this->from($page)->post($action, $this->form(['contact' => str_repeat('1', 21)]))->assertSessionHasErrors('contact');
        $this->from($page)->post($action, $this->form())->assertSessionHasNoErrors();
    }

    public function test_public_form(): void
    {
        $this->makeFarmer();

        $this->assertOnlyNumbersAccepted('/farmer/register', '/farmer/register');
        $this->assertSame(1, PendingRegistration::count());
    }

    public function test_admin_form(): void
    {
        $this->makeFarmer();
        $this->actingAsStaff('admin');

        $this->assertOnlyNumbersAccepted('/admin/farmers/register', '/admin/farmers/add');
        $this->assertDatabaseHas('farmers', ['name' => 'Pedro Penduko', 'contact' => '09181234567']);
    }

    public function test_collector_form(): void
    {
        $this->makeFarmer();
        $this->actingAsStaff('collector');

        $this->assertOnlyNumbersAccepted('/collector/farmers/register', '/collector/farmers/add');
        $this->assertDatabaseHas('pending_registrations', ['name' => 'Pedro Penduko', 'contact' => '09181234567']);
    }

    public function test_edit_farmer(): void
    {
        $this->makeFarmer('F001', ['contact' => '09170000000']);
        $this->actingAsStaff('admin');
        $form = ['farmer_id' => 'F001', 'name' => 'Juan', 'irrigation_area' => 'IA-001', 'status' => 'Active', 'tenurial_status' => 'Tag-iya'];

        $this->from('/admin/farmers')->post('/admin/farmers/edit', $form + ['contact' => 'klklilj'])
            ->assertSessionHasErrors(['contact' => 'The contact number must contain numbers only.']);
        $this->assertSame('09170000000', Farmer::find('F001')->contact);

        $this->from('/admin/farmers')->post('/admin/farmers/edit', $form + ['contact' => '09181111111'])->assertSessionHasNoErrors();
        $this->assertSame('09181111111', Farmer::find('F001')->contact);
    }

    public function test_csv_import_names_the_row(): void
    {
        $this->makeFarmer();
        $this->actingAsStaff('admin');
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, "name,irrigation_area,contact\nAna Reyes,IA-001,0917-111\n");

        $this->post('/admin/import/farmers', ['file' => new UploadedFile($path, 'farmers.csv', 'text/csv', null, true), 'mode' => 'import']);

        $this->assertFalse(session('import_result')['ok']);
        $this->assertStringContainsString('Row 2: The contact number must contain numbers only.', implode(' ', session('import_result')['errors']));
        $this->assertSame(1, Farmer::count());
    }

    public function test_fields_stop_letters_in_the_browser_too(): void
    {
        $this->get('/farmer/register')->assertSee('data-digits-only', false);

        $this->actingAsStaff('admin');
        $this->get('/admin/farmers/register')->assertSee('data-digits-only', false);
        $this->get('/admin/farmers')->assertSee('data-digits-only', false);
    }
}
