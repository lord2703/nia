<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('collector_areas')->truncate();
        DB::table('admin_users')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $now = now();

        DB::table('admin_users')->insert([
            [
                //admin account para sa testing
                'username'   => 'admin',
                'password'   => Hash::make('admin123'),
                'full_name'  => 'System Administrator',
                'email'      => 'admin@nia.gov.ph',
                'role'       => 'admin',
                'status'     => 'active',
                'farmer_id'  => null,
                'created_at' => $now,
                'last_login' => null,
            ],
            
            //superadmin account para sa testing
            [
                'username'   => 'superadmin',
                'password'   => Hash::make('superadmin123'),
                'full_name'  => 'Super Administrator',
                'email'      => 'superadmin@nia.gov.ph',
                'role'       => 'admin',
                'status'     => 'active',
                'farmer_id'  => null,
                'created_at' => $now,
                'last_login' => null,
            ],

            //collectors account para sa testing
            [
                'username'   => 'collector1',
                'password'   => Hash::make('collector123'),
                'full_name'  => 'Juan Collector',
                'email'      => 'collector1@nia.gov.ph',
                'role'       => 'collector',
                'status'     => 'active',
                'farmer_id'  => null,
                'created_at' => $now,
                'last_login' => null,
            ],
            [
                'username'   => 'collector2',
                'password'   => Hash::make('collector123'),
                'full_name'  => 'Maria Collector',
                'email'      => 'collector2@nia.gov.ph',
                'role'       => 'collector',
                'status'     => 'active',
                'farmer_id'  => null,
                'created_at' => $now,
                'last_login' => null,
            ],
        ]);

        $this->command->info('✅ Accounts seeded successfully!');
        $this->command->table(
            ['Role', 'Username', 'Password'],
            [
                ['Admin',     'admin',      'admin123'],
                ['Admin',     'superadmin', 'superadmin123'],
                ['Collector', 'collector1', 'collector123'],
                ['Collector', 'collector2', 'collector123'],
            ]
        );
    }
}