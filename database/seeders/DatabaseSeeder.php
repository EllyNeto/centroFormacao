<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $adminEmail = (string) env('ADMIN_EMAIL', 'admin@academia.ao');
        $adminName = (string) env('ADMIN_NAME', 'Administrador');
        $adminPassword = (string) env('ADMIN_PASSWORD', 'Academia@2026');

        User::updateOrCreate(
            ['email' => $adminEmail],
            [
                'name' => $adminName,
                'role' => User::ROLE_ADMIN,
                'password' => $adminPassword,
                'email_verified_at' => now(),
            ]
        );
    }
}
