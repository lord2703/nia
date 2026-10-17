<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// First staff accounts for an empty database ("php artisan db:seed"). It never touches existing
// accounts, so running it again on a live system can't reset anyone's password.
class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('admin_users')->exists()) {
            $this->command->warn('Staff accounts already exist; nothing was changed.');
            return;
        }

        // Production gets random passwords shown once below; local copies keep the easy ones from the README.
        $production = app()->isProduction();
        $password   = fn (string $local) => $production ? Str::password(16, symbols: false) : $local;

        $accounts = [
            ['admin',      'System Administrator', 'admin@nia.gov.ph',      'admin',     $password('admin123')],
            ['collector1', 'Juan Collector',       'collector1@nia.gov.ph', 'collector', $password('collector123')],
            ['collector2', 'Maria Collector',      'collector2@nia.gov.ph', 'collector', $password('collector123')],
        ];

        foreach ($accounts as [$username, $name, $email, $role, $plain]) {
            DB::table('admin_users')->insert([
                'username'   => $username,
                'password'   => Hash::make($plain),
                'full_name'  => $name,
                'email'      => $email,
                'role'       => $role,
                'status'     => 'active',
                'farmer_id'  => null,
                'created_at' => now(),
                'last_login' => null,
            ]);
        }

        $this->command->info('Accounts created. Write these passwords down now; they are not shown again:');
        $this->command->table(['Role', 'Username', 'Password'], array_map(
            fn ($a) => [ucfirst($a[3]), $a[0], $a[4]], $accounts
        ));
        $this->command->warn('Change every password and email after the first sign-in.');
    }
}
