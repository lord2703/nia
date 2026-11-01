<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\Notification;
use App\Models\PendingRegistration;
use App\Mail\PasswordResetLink;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

// Attack tests: each test tries an attack (access control, logins, injection, XSS, uploads, tampering) and passes when it is blocked.
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    // Every field name the controllers read, used to fuzz requests with unexpected values.
    const FIELDS = [
        'area', 'area_code', 'area_name', 'amount', 'civil_status', 'confirm_password', 'contribution_date', 'cropping_season',
        'current_password', 'date_from', 'date_to', 'delete_all', 'email', 'farmer_id', 'filter', 'format', 'from', 'full_name',
        'id', 'ids', 'key', 'location', 'membership_fee_paid', 'method', 'mode', 'name', 'new_password', 'page', 'password',
        'payment_method', 'q', 'receipt_no', 'reg_id', 'remarks', 'report_id', 'review_note', 'review_status', 'role', 'search',
        'season', 'source', 'status', 'tab', 'to', 'token', 'type', 'username', 'contact', 'irrigation_area', 'areas',
    ];

    private function staffRoutes(string $prefix): array
    {
        $routes = [];
        foreach (Route::getRoutes() as $route) {
            if (str_starts_with($route->uri(), $prefix . '/')) {
                $uri = str_replace(['{type}', '{name}'], ['farmers', 'bfia-backup-2026-01-01_000000.sql.gz.enc'], $route->uri());
                $routes[] = [in_array('POST', $route->methods(), true) ? 'POST' : 'GET', '/' . $uri];
            }
        }
        return $routes;
    }

    // ── E2 Broken access control ────────────────────────────────────────────────────

    public function test_logged_out_visitors_are_sent_to_login_from_every_staff_route(): void
    {
        foreach (array_merge($this->staffRoutes('admin'), $this->staffRoutes('collector')) as [$method, $uri]) {
            $this->call($method, $uri)->assertRedirect('/login');
        }
    }

    public function test_collectors_cannot_use_any_admin_route_and_admins_cannot_use_collector_routes(): void
    {
        $this->makeFarmer();
        $this->actingAsStaff('collector');
        foreach ($this->staffRoutes('admin') as [$method, $uri]) {
            $this->call($method, $uri, ['farmer_id' => 'F001', 'username' => 'evil', 'role' => 'admin', 'full_name' => 'X',
                'email' => 'evil@example.com', 'password' => 'Very-Long-Pass-123', 'status' => 'active'])
                ->assertRedirect('/collector/dashboard');
        }
        $this->assertDatabaseMissing('admin_users', ['username' => 'evil']);
        $this->assertDatabaseHas('farmers', ['farmer_id' => 'F001']);

        $this->actingAsStaff('admin');
        foreach ($this->staffRoutes('collector') as [$method, $uri]) {
            $this->call($method, $uri)->assertRedirect('/admin/dashboard');
        }
    }

    public function test_collectors_have_no_route_to_delete_farmers(): void
    {
        $this->makeFarmer();
        $this->actingAsStaff('collector');
        $this->post('/collector/farmers/delete', ['farmer_id' => 'F001'])->assertNotFound();
        $this->assertDatabaseHas('farmers', ['farmer_id' => 'F001']);
    }

    public function test_collectors_can_only_delete_their_own_pending_submissions(): void
    {
        $this->makeFarmer();
        $other = $this->actingAsStaff('collector');
        $reg = PendingRegistration::create(['farmer_id' => 'F050', 'name' => 'Theirs', 'irrigation_area' => 'IA-001', 'contact' => '1',
            'status' => 'Active', 'review_status' => 'pending', 'submitted_by' => $other->id, 'submitted_at' => now()]);

        $this->actingAsStaff('collector');
        $this->post('/collector/farmers/delete-pending', ['reg_id' => $reg->id]);
        $this->assertDatabaseHas('pending_registrations', ['id' => $reg->id]);
    }

    public function test_wrong_http_methods_are_refused(): void
    {
        $this->actingAsStaff('admin');
        foreach (['PUT', 'PATCH', 'DELETE'] as $method) {
            $this->call($method, '/admin/farmers/delete', ['farmer_id' => 'F001'])->assertStatus(405);
            $this->call($method, '/admin/users/edit')->assertStatus(405);
        }
        $this->get('/admin/farmers/delete')->assertStatus(405);
        $this->get('/logout')->assertStatus(405);
    }

    public function test_deactivating_an_account_or_changing_its_role_or_password_ends_its_sessions(): void
    {
        foreach ([['status' => 'inactive'], ['role' => 'collector'], ['password' => Hash::make('Changed-Pass-2026')]] as $change) {
            $user = $this->actingAsStaff('admin');
            $this->get('/admin/dashboard')->assertOk();
            $user->update($change);
            $this->get('/admin/dashboard')->assertRedirect('/login');
            $this->get('/login')->assertSee('your account was changed');
        }
    }

    public function test_changing_your_own_password_keeps_you_signed_in(): void
    {
        $user = $this->actingAsStaff('collector');
        $this->post('/collector/profile/password', [
            'current_password' => 'password123', 'new_password' => 'Fresh-Pass-2026x', 'confirm_password' => 'Fresh-Pass-2026x',
        ])->assertRedirect();
        $this->assertTrue(Hash::check('Fresh-Pass-2026x', $user->fresh()->password));
        $this->get('/collector/dashboard')->assertOk();
    }

    public function test_pages_are_closed_after_logout(): void
    {
        $this->actingAsStaff('admin');
        $this->post('/logout')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    // ── E3 Authentication ───────────────────────────────────────────────────────────

    public function test_seeded_default_passwords_are_never_used_in_production_and_seeding_never_resets_accounts(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->artisan('db:seed', ['--class' => UserSeeder::class, '--force' => true])->assertSuccessful();
        $this->assertFalse(Hash::check('admin123', AdminUser::where('username', 'admin')->value('password')));

        $hash = AdminUser::where('username', 'admin')->value('password');
        $this->artisan('db:seed', ['--class' => UserSeeder::class, '--force' => true])->assertSuccessful();
        $this->assertSame($hash, AdminUser::where('username', 'admin')->value('password'));
        $this->assertSame(3, AdminUser::count());
    }

    public function test_one_ip_cannot_spray_passwords_across_many_usernames(): void
    {
        foreach (range(1, 20) as $i) {
            $this->post('/login', ['username' => "user{$i}", 'password' => 'Summer2026!']);
        }
        AdminUser::create(['username' => 'real', 'password' => Hash::make('Real-Pass-2026'), 'full_name' => 'R', 'email' => 'r@example.com', 'role' => 'admin', 'status' => 'active']);
        $this->post('/login', ['username' => 'real', 'password' => 'Real-Pass-2026']);
        $this->get('/login')->assertSee('Too many failed login attempts');
    }

    public function test_an_account_lockout_alerts_the_admins(): void
    {
        foreach (range(1, 6) as $i) {
            $this->post('/login', ['username' => 'admin', 'password' => "guess{$i}"]);
        }
        $this->assertSame(1, Notification::where('type', 'login_lockout')->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'Account Locked']);
    }

    public function test_login_answers_the_same_for_unknown_users_and_rejects_odd_input(): void
    {
        AdminUser::create(['username' => 'maria', 'password' => Hash::make('Real-Pass-2026'), 'full_name' => 'M', 'email' => 'm@example.com', 'role' => 'collector', 'status' => 'active']);
        $same = ['login' => 'Invalid username or password.'];
        $this->post('/login', ['username' => 'maria', 'password' => 'wrong'])->assertSessionHasErrors($same);
        $this->post('/login', ['username' => 'nobody', 'password' => 'wrong'])->assertSessionHasErrors($same);

        foreach ([['username' => ['a'], 'password' => 'x'], ['username' => 'maria', 'password' => ['x']], ['username' => 'maria', 'password' => ''],
                  ['username' => "maria' OR '1'='1", 'password' => "' OR '1'='1"], ['username' => 'maria', 'password' => true]] as $attempt) {
            $status = $this->post('/login', $attempt)->getStatusCode();
            $this->assertContains($status, [302, 400]); // 400 = list sent where text is expected (RejectUnexpectedArrays)
            $this->assertNull(session('admin_logged_in'));
        }
    }

    public function test_breached_and_short_passwords_are_refused(): void
    {
        // The fake breach list contains "password123" (SHA-1 suffix after the 5-character prefix).
        $sha = strtoupper(sha1('password123'));
        static::$pwnedResponse = substr($sha, 5) . ":12345\r\nAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA:1";

        $this->actingAsStaff('admin');
        foreach (['password123', 'short'] as $bad) {
            $this->post('/admin/users/add', ['username' => 'newstaff', 'full_name' => 'New', 'email' => 'new@example.com',
                'password' => $bad, 'role' => 'collector', 'status' => 'active'])->assertSessionHasErrors('password');
        }
        $this->assertDatabaseMissing('admin_users', ['username' => 'newstaff']);
    }

    public function test_reset_link_uses_app_url_even_with_a_forged_host_header(): void
    {
        Mail::fake();
        config(['app.url' => 'https://bfia.example.org']);
        AdminUser::create(['username' => 'maria', 'password' => Hash::make('Real-Pass-2026'), 'full_name' => 'M', 'email' => 'm@example.com', 'role' => 'collector', 'status' => 'active']);

        $this->withHeader('Host', 'evil.example.com')->post('/forgot-password', ['email' => 'm@example.com']);
        Mail::assertSent(PasswordResetLink::class, fn ($mail) => str_starts_with($mail->url, 'https://bfia.example.org/reset-password/'));
    }

    // ── E5 / E6 Injection and XSS ──────────────────────────────────────────────────

    public function test_injection_text_is_treated_as_plain_text(): void
    {
        $this->makeFarmer();
        foreach (["' OR '1'='1", "'; DROP TABLE farmers; --", '{{7*7}}', '%', '_'] as $evil) {
            $this->getJson('/search?q=' . urlencode($evil))->assertOk()->assertJsonCount(0);
        }
        $this->actingAsStaff('admin');
        foreach (["' OR 1=1 --", "1) UNION SELECT password FROM admin_users --"] as $evil) {
            $this->get('/admin/farmers?search=' . urlencode($evil))->assertOk()->assertDontSee('$2y$');
            $this->get('/admin/contributions?search=' . urlencode($evil) . '&status=' . urlencode($evil))->assertOk();
        }
        $this->assertSame(1, Farmer::count());
    }

    public function test_stored_scripts_show_as_text_on_every_page(): void
    {
        $evil = '<script>alert(1)</script>"><img src=x onerror=alert(2)>';
        $this->makeFarmer('F001', ['name' => $evil, 'address' => $evil, 'notes' => $evil]);
        Contribution::create(['receipt_no' => 'C001', 'farmer_id' => 'F001', 'contribution_date' => '2026-09-01', 'amount' => 100,
            'status' => 'Overdue', 'remarks' => $evil, 'cropping_season' => '<script>alert(1)</script>']);
        PendingRegistration::create(['farmer_id' => 'F002', 'name' => $evil, 'irrigation_area' => 'IA-001', 'contact' => '1',
            'status' => 'Active', 'review_status' => 'pending', 'submitted_at' => now(), 'review_note' => $evil]);

        // A collector can choose their own display name; it is shown to admins on the Users page inside onclick='...'.
        $quote = "x');alert(3);//";
        $collector = $this->actingAsStaff('collector');
        $this->post('/collector/profile/update', ['full_name' => $quote, 'email' => 'c@example.com']);
        $this->assertSame($quote, $collector->fresh()->full_name);

        $this->actingAsStaff('admin');
        foreach (['dashboard', 'farmers', 'farmers?tab=pending', 'farmers?tab=history', 'contributions', 'reports', 'audit', 'users', 'farmers/data-record?farmer_id=F001'] as $page) {
            $this->get('/admin/' . $page)->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<img src=x', false)
                ->assertDontSee($quote, false);
        }
        $this->actingAsStaff('collector');
        foreach (['dashboard', 'contributions', 'overdue', 'receipts', 'farmers'] as $page) {
            $this->get('/collector/' . $page)->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<img src=x', false);
        }
    }

    public function test_csv_exports_neutralise_formulas(): void
    {
        $this->makeFarmer('F001', ['name' => '=HYPERLINK("http://evil.example","click")']);
        Contribution::create(['receipt_no' => 'C001', 'farmer_id' => 'F001', 'contribution_date' => now()->toDateString(), 'amount' => 100,
            'status' => 'Paid', 'remarks' => '@SUM(1+1)']);

        $this->actingAsStaff('collector');
        $csv = $this->get('/collector/contributions/export')->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'@SUM", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
        $this->assertStringNotContainsString(',"=HYPERLINK', $csv);
    }

    // ── E8 File upload ─────────────────────────────────────────────────────────────

    public function test_gcash_upload_only_accepts_real_images(): void
    {
        $this->actingAsStaff('admin');
        // Real files (not fakes) so the type is detected from the content, as on the live server.
        $real = function (string $name, string $content) {
            $path = tempnam(sys_get_temp_dir(), 'up');
            file_put_contents($path, $content);
            return new UploadedFile($path, $name, null, null, true);
        };
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $bad = [
            $real('qr.jpg', '<?php echo "not an image"; ?>'),
            $real('shell.php.jpg', '<?php echo 1; ?>'),
            $real('qr.png', "GIF89a<?php echo 1; ?>"),
            $real('qr.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>'),
            $real('qr.php', $png),
            $real('big.png', $png . str_repeat("\0", 2100 * 1024)),
        ];
        foreach ($bad as $i => $file) {
            $status = $this->postJson('/admin/settings/gcash-qr', ['qr_image' => $file])->getStatusCode();
            $this->assertSame(422, $status, "file #{$i} ({$file->getClientOriginalName()}) was not refused");
        }
        $this->assertDatabaseMissing('system_settings', ['setting_key' => 'gcash_qr_image', 'setting_value' => null]);
        $this->postJson('/admin/settings/gcash-qr', ['qr_image' => $real('qr.png', $png)])->assertOk();
    }

    public function test_backup_download_cannot_reach_other_files(): void
    {
        $this->actingAsStaff('admin');
        foreach (['..%2F..%2F.env', '.env', 'laravel.log', 'bfia-backup-..%2F.env', '%2e%2e%2f%2e%2e%2fcomposer.json'] as $name) {
            $this->get('/admin/settings/backup/' . $name)->assertNotFound();
        }
    }

    // ── E9 Business logic ──────────────────────────────────────────────────────────

    public function test_money_fields_reject_negative_zero_and_huge_values(): void
    {
        $this->makeFarmer();
        $this->actingAsStaff('admin');
        foreach ([-100, 0, 100000000000, 'abc'] as $amount) {
            $this->post('/admin/contributions/add', ['receipt_no' => 'C' . random_int(100, 999), 'farmer_id' => 'F001',
                'contribution_date' => '2026-09-01', 'amount' => $amount, 'status' => 'Paid'])->assertSessionHasErrors('amount');
        }
        $this->post('/admin/settings/save', ['org_name' => 'BFIA', 'default_rate' => 1500, 'grace_period' => 30, 'late_penalty' => 500,
            'fiscal_year' => 2026, 'login_attempts' => 5, 'session_timeout' => 60])->assertSessionHasErrors('late_penalty');
        $this->assertSame(0, Contribution::count());
    }

    public function test_extra_fields_cannot_change_roles_status_ids_or_workflow(): void
    {
        $this->makeFarmer();
        $collector = $this->actingAsStaff('collector');
        $this->post('/collector/profile/update', ['full_name' => 'Me', 'email' => 'me@example.com',
            'role' => 'admin', 'status' => 'active', 'username' => 'hacker', 'password' => 'x']);
        $fresh = $collector->fresh();
        $this->assertSame(['collector', $collector->username, $collector->password], [$fresh->role, $fresh->username, $fresh->password]);

        $this->post('/farmer/register', ['name' => 'Sneaky', 'irrigation_area' => 'IA-001', 'contact' => '0917', 'date_of_birth' => '1980-05-05', 'address' => 'Barbaza', 'privacy_consent' => '1',
            'review_status' => 'approved', 'farmer_id' => 'F999', 'submitted_by' => $collector->id, 'total_paid' => 99999, 'status' => 'Inactive']);
        $reg = PendingRegistration::where('name', 'Sneaky')->firstOrFail();
        $this->assertSame(['pending', 'F002', null, 'Active'], [$reg->review_status, $reg->farmer_id, $reg->submitted_by, $reg->status]);
        $this->assertDatabaseMissing('farmers', ['name' => 'Sneaky']);
    }

    public function test_registration_spam_trap_and_rate_limit(): void
    {
        $this->makeFarmer();
        $form = ['name' => 'Bot Farmer', 'irrigation_area' => 'IA-001', 'contact' => '0917', 'date_of_birth' => '1980-05-05', 'address' => 'Barbaza', 'privacy_consent' => '1'];
        $this->post('/farmer/register', $form + ['website' => 'http://spam.example'])->assertRedirect('/farmer/register')->assertSessionHas('success');
        $this->assertDatabaseMissing('pending_registrations', ['name' => 'Bot Farmer']);

        foreach (range(1, 20) as $i) {
            $this->post('/farmer/register', ['name' => "Flood {$i}"] + $form);
        }
        // 20 requests per hour per IP, the spam-trap one included.
        $this->post('/farmer/register', ['name' => 'Flood 21'] + $form)->assertStatus(429);
        $this->assertSame(19, PendingRegistration::count());
    }

    // ── E10 / E15 Unexpected input and resource abuse ──────────────────────────────

    public function test_arrays_huge_strings_and_odd_values_never_cause_a_server_error(): void
    {
        $this->makeFarmer();
        $values = [['x', 'y'], str_repeat('A', 20000), "\0\n\r", '-1', '99999999999999999999', ['nested' => ['deep' => 1]]];

        $errors = [];
        $check = function (string $method, string $uri) use ($values, &$errors) {
            foreach ($values as $value) {
                $response = $this->call($method, $uri, array_fill_keys(self::FIELDS, $value));
                if ($response->getStatusCode() >= 500) {
                    $errors[] = "{$method} {$uri} with " . json_encode(is_string($value) ? substr($value, 0, 20) : $value)
                        . ': ' . ($response->exception ? get_class($response->exception) . ' ' . substr($response->exception->getMessage(), 0, 120) : $response->getStatusCode());
                }
            }
        };

        foreach ([['GET', '/'], ['GET', '/search'], ['GET', '/farmer-detail'], ['GET', '/privacy'], ['POST', '/farmer/register'],
                  ['POST', '/login'], ['POST', '/forgot-password'], ['POST', '/reset-password']] as [$method, $uri]) {
            $check($method, $uri);
        }
        foreach (['admin', 'collector'] as $role) {
            foreach ($this->staffRoutes($role) as [$method, $uri]) {
                if (in_array($uri, ['/admin/settings/backup', '/admin/users/delete'], true)) {
                    continue; // makes a real backup / deletes the signed-in user's own row: covered elsewhere
                }
                $this->actingAsStaff($role);
                $check($method, $uri);
            }
        }
        $this->assertSame([], $errors, implode("
", $errors));
    }

    public function test_public_lookup_is_rate_limited(): void
    {
        $this->makeFarmer();
        foreach (range(1, 60) as $i) {
            $this->getJson('/farmer-detail?id=F' . str_pad($i, 3, '0', STR_PAD_LEFT));
        }
        $this->getJson('/farmer-detail?id=F001')->assertStatus(429);
    }

    // ── E13 / E14 Server, headers and disclosure ───────────────────────────────────

    public function test_security_headers_are_sent(): void
    {
        $response = $this->get('/');
        foreach (['X-Frame-Options' => 'SAMEORIGIN', 'X-Content-Type-Options' => 'nosniff', 'Referrer-Policy' => 'strict-origin-when-cross-origin'] as $header => $value) {
            $response->assertHeader($header, $value);
        }
        $this->assertStringContainsString("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("object-src 'none'", $response->headers->get('Content-Security-Policy'));
        $this->assertFalse($response->headers->has('X-Powered-By'));
    }

    public function test_error_pages_show_no_internals(): void
    {
        config(['app.debug' => false]);
        $this->get('/admin/../../.env')->assertNotFound()->assertDontSee('APP_KEY');
        $this->get('/no-such-page')->assertNotFound()->assertDontSee('Stack trace')->assertDontSee(base_path());
    }

    // ── Part D Incident readiness ──────────────────────────────────────────────────

    public function test_everyone_can_be_signed_out_at_once(): void
    {
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert([
            ['id' => 'a', 'user_id' => null, 'ip_address' => '1.1.1.1', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()],
            ['id' => 'b', 'user_id' => null, 'ip_address' => '1.1.1.2', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()],
        ]);
        $this->artisan('security:sign-out-everyone', ['--force' => true])->assertSuccessful();
        $this->assertSame(0, DB::table('sessions')->count());
    }
}
