<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\SystemSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// LoginController (attempt limit, POST logout) and the idle timeout in AdminMiddleware/CollectorMiddleware.
class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function user(): AdminUser
    {
        return AdminUser::create([
            'username' => 'admin', 'password' => Hash::make('secret123'), 'full_name' => 'Admin',
            'email' => 'admin@example.com', 'role' => 'admin', 'status' => 'active',
        ]);
    }

    public function test_login_is_locked_after_the_configured_number_of_failures(): void
    {
        $this->user();
        SystemSetting::set('login_attempts', '3');

        for ($i = 0; $i < 3; $i++) {
            $this->post('/login', ['username' => 'admin', 'password' => 'wrong'])
                ->assertSessionHasErrors(['login' => 'Invalid username or password.']);
        }

        // Even the right password is refused while locked.
        $this->post('/login', ['username' => 'admin', 'password' => 'secret123'])
            ->assertSessionHasErrors('login');
        $this->assertStringContainsString('Too many failed login attempts', session('errors')->first('login'));
    }

    public function test_successful_login_and_post_logout(): void
    {
        $this->user();

        $this->post('/login', ['username' => 'admin', 'password' => 'secret123'])
            ->assertRedirect('/admin/dashboard');

        $this->get('/logout')->assertStatus(405);
        $this->post('/logout')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_changing_your_own_password_needs_the_current_one_and_is_logged(): void
    {
        foreach (['admin', 'collector'] as $role) {
            $user = $this->actingAsStaff($role);
            $new = 'Fresh-pass-' . $role . '-2026';

            $this->post("/{$role}/profile/password", ['current_password' => 'wrong-one', 'new_password' => $new, 'confirm_password' => $new])
                ->assertSessionHasErrors('current_password');
            $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password123', $user->fresh()->password));

            $this->post("/{$role}/profile/password", ['current_password' => 'password123', 'new_password' => $new, 'confirm_password' => $new])
                ->assertSessionHasNoErrors();
            $this->assertTrue(\Illuminate\Support\Facades\Hash::check($new, $user->fresh()->password), $role);
            $this->assertSame(1, \App\Models\AuditLog::where('action', 'Change Password')->where('performed_by', $user->id)->count(), $role);
            $this->get("/{$role}/dashboard")->assertOk(); // this session stays signed in
        }
    }

    public function test_a_long_username_still_shows_its_sign_out_as_a_logout(): void
    {
        $user = $this->actingAsStaff('admin');
        $user->update(['username' => str_repeat('a', 50)]);
        $this->withSession(['admin_username' => $user->username]);

        $this->post('/logout')->assertRedirect('/login');

        $username = \App\Models\LoginLog::latest('id')->value('username');
        $this->assertStringEndsWith(' [LOGOUT]', $username);
        $this->assertLessThanOrEqual(50, strlen($username));
    }

    public function test_idle_session_is_signed_out(): void
    {
        SystemSetting::set('session_timeout', '600');
        $this->actingAsStaff('admin');
        $this->withSession(['last_activity' => time() - 601]);

        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/login')->assertSee('signed out after a period of inactivity');
    }

    public function test_notification_polling_does_not_keep_the_session_alive(): void
    {
        SystemSetting::set('session_timeout', '600');
        $this->actingAsStaff('admin');
        $this->withSession(['last_activity' => time() - 300]);

        $this->getJson('/admin/ajax/get-notifications')->assertOk();
        $this->assertLessThan(time() - 200, session('last_activity'));

        $this->withSession(['last_activity' => time() - 601]);
        $this->getJson('/admin/ajax/get-notifications')->assertStatus(401);
    }
}
