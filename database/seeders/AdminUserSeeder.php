<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => (string) config('smartbackup.admin.email')],
            [
                'name' => 'Smart Backup Administrator',
                'password' => (string) config('smartbackup.admin.password'),
                'is_admin' => true,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
