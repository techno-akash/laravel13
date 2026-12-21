<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (app()->environment('production') && (! filled($email) || ! filled($password))) {
            $this->command?->warn('AdminUserSeeder skipped: set ADMIN_EMAIL and ADMIN_PASSWORD in production.');

            return;
        }

        $admin = User::query()->firstOrCreate(
            ['email' => $email ?: 'admin@example.com'],
            [
                'name' => 'Admin',
                'mobile' => '9000000000',
                'password' => $password ?: 'password',
            ],
        );

        $admin->forceFill(['is_admin' => true])->save();
    }
}
