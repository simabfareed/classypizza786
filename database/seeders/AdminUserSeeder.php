<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('app.admin.email');
        $password = config('app.admin.password');

        if (User::where('email', $email)->exists()) {
            return; // Never reset an existing admin's password on re-seed.
        }

        if (blank($password) || $password === 'change-me') {
            if (app()->isProduction()) {
                throw new RuntimeException('Set a strong ADMIN_PASSWORD in .env before seeding production.');
            }

            $password = 'change-me';
        }

        User::create([
            'email' => $email,
            'name' => config('app.admin.name'),
            'password' => $password,
            'role' => User::ROLE_ADMIN,
            'phone' => '+1 (587) 601-5186',
            'email_verified_at' => now(),
        ]);
    }
}
