<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $password = (string) config('services.admin.default_password');

        if (strlen($password) < 12) {
            throw new RuntimeException('Set ADMIN_DEFAULT_PASSWORD (minimal 12 karakter) sebelum menjalankan seeder admin.');
        }

        DB::table('users')->updateOrInsert(
            ['email' => 'admin@pdam.com'],
            [
                'name' => 'Administrator PDAM',
                'username' => 'admin',
                'password' => Hash::make($password),
                'role' => 'super_admin',
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }
}
