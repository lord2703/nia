<?php

namespace Tests\Feature;

use App\Mail\PasswordResetLink;
use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $status = 'active'): AdminUser
    {
        return AdminUser::create([
            'username' => 'maria', 'password' => Hash::make('old-password'), 'full_name' => 'Maria Santos',
            'email' => 'maria@example.com', 'role' => 'collector', 'status' => $status,
        ]);
    }

    public function test_reset_link_lets_staff_set_a_new_password_once(): void
    {
        Mail::fake();
        $user = $this->staff();

        $this->get('/login')->assertOk()->assertSee('Forgot password?');
        $this->post('/forgot-password', ['email' => 'maria@example.com'])
            ->assertRedirect('/forgot-password')->assertSessionHas('status');

        $url = null;
        Mail::assertSent(PasswordResetLink::class, function ($mail) use (&$url) {
            $url = $mail->url;
            return $mail->hasTo('maria@example.com');
        });
        $token = basename($url);

        // Only a hash of the token is stored.
        $this->assertDatabaseMissing('password_resets', ['token' => $token]);

        $this->get("/reset-password/{$token}")->assertOk()->assertSee('maria');
        $this->post('/reset-password', ['token' => $token, 'password' => 'new-password-1', 'password_confirmation' => 'nope'])
            ->assertSessionHasErrors('password');
        $this->post('/reset-password', ['token' => $token, 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])
            ->assertRedirect('/login');

        $this->assertTrue(Hash::check('new-password-1', $user->fresh()->password));
        $this->get("/reset-password/{$token}")->assertRedirect('/forgot-password');
        $this->post('/login', ['username' => 'maria', 'password' => 'new-password-1'])->assertRedirect('/collector/dashboard');
    }

    public function test_unknown_or_inactive_emails_get_the_same_answer_and_no_mail(): void
    {
        Mail::fake();
        $this->staff('inactive');

        $this->post('/forgot-password', ['email' => 'maria@example.com'])->assertSessionHas('status');
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('status');

        Mail::assertNothingSent();
        $this->assertSame(0, DB::table('password_resets')->count());
    }

    public function test_expired_link_is_refused(): void
    {
        $user = $this->staff();
        DB::table('password_resets')->insert([
            'user_id' => $user->id, 'token' => hash('sha256', 'expired-token'),
            'created_at' => now()->subHours(2), 'expires_at' => now()->subHour(),
        ]);

        $this->get('/reset-password/expired-token')->assertRedirect('/forgot-password');
        $this->post('/reset-password', ['token' => 'expired-token', 'password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh'])
            ->assertRedirect('/forgot-password');
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }
}
