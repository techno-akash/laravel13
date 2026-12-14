<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'mobile' => '9000000000',
                'password' => 'password',
            ],
        );

        $admin->forceFill(['is_admin' => true])->save();
    }
}
