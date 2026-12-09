<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Test logins for a LOCAL copy of the site only (used to click through the
 * customer portal and admin panel after the Laravel 13 upgrade).
 * Run: php artisan db:seed --class=LocalTestAccountsSeeder
 *
 * Customer portal: http://127.0.0.1:8000/corporate/login
 *   localtest.customer@example.test / LocalTest#2026
 * Admin panel:     http://127.0.0.1:8000/admin
 *   localtest.admin@example.test / LocalTest#2026
 *
 * Never run this on the live server.
 */
class LocalTestAccountsSeeder extends Seeder
{
    public const PASSWORD = 'LocalTest#2026';

    public function run()
    {
        if (app()->environment('production')) {
            $this->command->error('Refusing to create test accounts in production.');
            return;
        }

        $now = now();

        DB::table('storeusers')->updateOrInsert(
            ['email' => 'localtest.customer@example.test'],
            ['fname' => 'Local', 'lname' => 'Tester', 'company' => 'Local Test Co', 'mobile' => '0500000000',
             'password' => Hash::make(self::PASSWORD), 'created_at' => $now, 'updated_at' => $now]
        );

        DB::table('admins')->updateOrInsert(
            ['email' => 'localtest.admin@example.test'],
            ['name' => 'Local Test Admin', 'fname' => 'Local', 'lname' => 'Admin', 'role' => 'superadmin',
             'password' => Hash::make(self::PASSWORD)]
        );

        $this->command->info('Local test accounts are ready (see this file for the logins).');
    }
}
