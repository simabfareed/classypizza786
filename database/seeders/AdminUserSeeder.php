<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'classypizza7867@gmail.com')],
            [
                'name' => env('ADMIN_NAME', 'Classy Pizza Admin'),
                'password' => env('ADMIN_PASSWORD', 'change-me'),
                'role' => User::ROLE_ADMIN,
                'phone' => '+1 (587) 601-5186',
                'email_verified_at' => now(),
            ],
        );
    }
}
