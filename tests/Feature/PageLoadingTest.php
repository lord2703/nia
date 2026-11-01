<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// Staff pages keep their content in .page-body, which navigate.js swaps; every page starts with a loading skeleton;
// a correct login is welcomed by a logo animation.
class PageLoadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_pages_have_the_swap_target_and_a_skeleton(): void
    {
        $this->makeFarmer();

        $this->actingAsStaff('admin');
        foreach (['dashboard', 'farmers', 'farmers/register', 'contributions', 'reports', 'audit', 'users', 'settings', 'profile'] as $page) {
            $this->assertStaffPage("/admin/{$page}");
        }

        $this->actingAsStaff('collector');
        foreach (['dashboard', 'record', 'contributions', 'overdue', 'receipts', 'farmers', 'farmers/register', 'profile'] as $page) {
            $this->assertStaffPage("/collector/{$page}");
        }
    }

    public function test_public_and_sign_in_pages_start_with_their_own_skeleton(): void
    {
        $pages = [
            '/' => 'home',
            '/privacy' => 'privacy',
            '/farmer/register' => 'register',
            '/login' => 'auth',
            '/forgot-password' => 'auth',
        ];

        foreach ($pages as $url => $shape) {
            $this->get($url)->assertOk()->assertSee("Skeleton.boot('{$shape}')", false);
        }
    }

    public function test_pages_with_date_fields_load_the_calendar(): void
    {
        $this->assertHasCalendar('/farmer/register');

        $this->actingAsStaff('admin');
        $this->assertHasCalendar('/admin/reports');

        $this->actingAsStaff('collector');
        $this->assertHasCalendar('/collector/record');
    }

    public function test_registration_forms_can_print_the_agreement(): void
    {
        $this->assertCanPrintAgreement('/farmer/register');

        $this->actingAsStaff('admin');
        $this->assertCanPrintAgreement('/admin/farmers/register');

        $this->actingAsStaff('collector');
        $this->assertCanPrintAgreement('/collector/farmers/register');
    }

    public function test_own_password_forms_stay_a_normal_browser_submit(): void
    {
        $this->actingAsStaff('admin');
        $this->get('/admin/profile')->assertOk()->assertSee('data-full-submit', false);

        $this->actingAsStaff('collector');
        $this->get('/collector/profile')->assertOk()->assertSee('data-full-submit', false);
    }

    public function test_welcome_animation_plays_once_after_a_correct_login_only(): void
    {
        $this->makeFarmer();
        AdminUser::create(['username' => 'maria', 'password' => Hash::make('Correct-Pass-1'), 'full_name' => 'Maria <b>Santos</b>', 'email' => 'maria@example.com', 'role' => 'admin', 'status' => 'active']);
        AdminUser::create(['username' => 'ana', 'password' => Hash::make('Correct-Pass-1'), 'full_name' => 'Ana', 'email' => 'ana@example.com', 'role' => 'collector', 'status' => 'inactive']);

        foreach ([['maria', 'wrong'], ['nobody', 'Correct-Pass-1'], ['ana', 'Correct-Pass-1']] as [$username, $password]) {
            $this->followingRedirects()->post('/login', compact('username', 'password'))
                ->assertOk()->assertSee('Staff Sign In')->assertDontSee('loginWelcome')->assertDontSee('login-welcome');
        }

        $this->followingRedirects()->post('/login', ['username' => 'maria', 'password' => 'Correct-Pass-1'])
            ->assertOk()->assertSee('id="loginWelcome"', false)->assertSee('login-welcome.css')->assertSee('login-welcome.js')
            ->assertSee('Maria &lt;b&gt;Santos&lt;/b&gt;', false)->assertDontSee('Maria <b>Santos</b>', false);

        $this->get('/admin/dashboard')->assertOk()->assertDontSee('loginWelcome')->assertDontSee('login-welcome');
    }

    private function assertStaffPage(string $url): void
    {
        $this->get($url)->assertOk()
            ->assertSee('data-nav-target=".page-body"', false)
            ->assertSee('<div class="page-body">', false)
            ->assertSee('Skeleton.boot()', false);
    }

    private function assertHasCalendar(string $page): void
    {
        $this->get($page)->assertOk()->assertSee('js/shared/datepicker.js', false)->assertSee('css/shared/datepicker.css', false);
    }

    private function assertCanPrintAgreement(string $page): void
    {
        $this->get($page)->assertOk()->assertSee('RegisterForm.print()', false)->assertSee('js/shared/print.js', false);
    }
}
