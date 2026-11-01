<?php

namespace Tests\Feature;

use App\Models\Farmer;
use App\Models\PendingRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// The registration forms are pages of their own: /farmer/register, /admin/farmers/register, /collector/farmers/register.
class RegistrationPagesTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $extra = []): array
    {
        return $extra + [
            'name' => 'Pedro Penduko', 'date_of_birth' => '1980-05-05', 'birthplace' => 'Barbaza', 'address' => 'Barbaza, Antique',
            'contact' => '09181234567', 'irrigation_area' => 'IA-001', 'tenurial_status' => ['Tag-iya'], 'privacy_consent' => '1',
        ];
    }

    public function test_public_registration_has_its_own_page_and_a_thank_you_after_submitting(): void
    {
        $this->makeFarmer();

        $home = $this->get('/')->assertOk();
        $home->assertSee('href="' . route('farmer.registration') . '"', false);
        $home->assertDontSee('farmerRegModal');

        $this->get('/farmer/register')->assertOk()
            ->assertSee('data-register-form', false)
            ->assertSee('Kasugtanan sa')
            ->assertSee('Before you start')
            ->assertSee('js/shared/register-form.js', false);

        // A failed submit comes back to the page with what was typed, including the area and checkboxes.
        $this->from('/farmer/register')->post('/farmer/register', $this->form(['contact' => '']))
            ->assertRedirect('/farmer/register');
        $this->get('/farmer/register')
            ->assertSee('The contact field is required', false)
            ->assertSee('value="Pedro Penduko"', false)
            ->assertSee('value="IA-001" selected', false)
            ->assertSee('value="Tag-iya" checked', false)
            ->assertSee('data-has-errors="1"', false);

        $this->post('/farmer/register', $this->form())->assertRedirect('/farmer/register');
        $this->get('/farmer/register')->assertSee('Registration submitted')->assertDontSee('data-register-form', false);
        $this->assertSame(1, PendingRegistration::where('name', 'Pedro Penduko')->count());
    }

    public function test_admin_registers_a_farmer_on_its_own_page(): void
    {
        $this->makeFarmer();
        $this->actingAsStaff('admin');

        $this->get('/admin/farmers')->assertOk()
            ->assertSee('href="' . route('admin.farmers.create') . '"', false)
            ->assertDontSee('id="addFarmerModal"', false);
        $this->get('/admin/farmers/register')->assertOk()
            ->assertSee('data-register-form', false)
            ->assertSee('Save &amp; Register', false)
            ->assertSee('Registration details')
            ->assertSee('Farmer ID <strong>F002</strong>', false);

        $this->from('/admin/farmers/register')->post('/admin/farmers/add', $this->form(['name' => '']))
            ->assertRedirect('/admin/farmers/register');

        $this->post('/admin/farmers/add', $this->form())->assertRedirect(route('admin.farmers.index', ['msg' => 'added']));
        $this->assertTrue(Farmer::where('name', 'Pedro Penduko')->exists());
    }

    public function test_collector_registers_a_farmer_on_its_own_page_for_admin_review(): void
    {
        $this->makeFarmer();
        $this->actingAsStaff('collector');

        $this->get('/collector/farmers')->assertOk()
            ->assertSee('href="' . route('collector.farmers.create') . '"', false)
            ->assertDontSee('id="registerModal"', false);
        $this->get('/collector/farmers/register')->assertOk()->assertSee('data-register-form', false)->assertSee('Submit for Review');

        $this->from('/collector/farmers/register')->post('/collector/farmers/add', $this->form(['name' => '']))
            ->assertRedirect('/collector/farmers/register');

        $this->post('/collector/farmers/add', $this->form())
            ->assertRedirect(route('collector.farmers.index', ['tab' => 'submissions', 'msg' => 'added']));
        $this->assertSame('pending', PendingRegistration::where('name', 'Pedro Penduko')->value('review_status'));
    }

    public function test_the_server_requires_what_the_forms_mark_as_required(): void
    {
        $this->makeFarmer();

        // Public form: date of birth and address, but not birthplace.
        foreach (['date_of_birth', 'address'] as $field) {
            $this->post('/farmer/register', $this->form([$field => '']))->assertSessionHasErrors($field);
        }
        $this->post('/farmer/register', $this->form(['birthplace' => '']))->assertSessionHasNoErrors();

        // Staff forms: birthplace too.
        $this->actingAsStaff('admin');
        foreach (['date_of_birth', 'address', 'birthplace'] as $field) {
            $this->post('/admin/farmers/add', $this->form([$field => '']))->assertSessionHasErrors($field);
        }
        $this->actingAsStaff('collector');
        foreach (['date_of_birth', 'address', 'birthplace'] as $field) {
            $this->post('/collector/farmers/add', $this->form([$field => '']))->assertSessionHasErrors($field);
        }
    }

    public function test_staff_register_pages_need_the_right_role(): void
    {
        $this->get('/admin/farmers/register')->assertRedirect();
        $this->get('/collector/farmers/register')->assertRedirect();

        $this->actingAsStaff('collector');
        $this->get('/admin/farmers/register')->assertRedirect();
    }
}
