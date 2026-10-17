<?php

namespace Tests;

use App\Models\AdminUser;
use App\Models\Farmer;
use App\Models\IrrigationArea;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    // What the fake breached-password service (api.pwnedpasswords.com) answers; empty = "not breached".
    protected static string $pwnedResponse = '';

    protected function setUp(): void
    {
        parent::setUp();
        static::$pwnedResponse = '';
        Http::fake(['api.pwnedpasswords.com/*' => fn () => Http::response(static::$pwnedResponse, 200)]);
    }

    // Signs in the same way LoginController does (session keys read by AdminMiddleware/CollectorMiddleware).
    protected function actingAsStaff(string $role = 'admin'): AdminUser
    {
        $user = AdminUser::create([
            'username'  => $role . uniqid(),
            'password'  => Hash::make('password123'),
            'full_name' => ucfirst($role) . ' User',
            'email'     => uniqid() . '@example.com',
            'role'      => $role,
            'status'    => 'active',
        ]);

        $this->withSession([
            'admin_logged_in' => true,
            'admin_id'        => $user->id,
            'admin_username'  => $user->username,
            'admin_name'      => $user->full_name,
            'admin_role'      => $role,
            'last_activity'   => time(),
            'auth_hash'       => $user->sessionHash(),
        ]);

        return $user;
    }

    protected function makeFarmer(string $farmerId = 'F001', array $overrides = []): Farmer
    {
        IrrigationArea::firstOrCreate(['area_code' => 'IA-001'], ['area_name' => 'Upper Canal', 'status' => 'active']);

        return Farmer::create($overrides + [
            'farmer_id'       => $farmerId,
            'name'            => 'Juan Dela Cruz',
            'irrigation_area' => 'IA-001',
            'contact'         => '09170000000',
            'email'           => 'juan@example.com',
            'status'          => 'Active',
            'total_paid'      => 0,
        ]);
    }
}
