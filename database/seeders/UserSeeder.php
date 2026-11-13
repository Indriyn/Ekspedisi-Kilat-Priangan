<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator',
                'email' => 'admin@example.test',
                'password' => 'Admin12345',
                'role' => 'admin',
                'force_change_password' => false,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'manajer'],
            [
                'name' => 'Manajer',
                'email' => 'manajer@example.test',
                'password' => 'Manajer12345',
                'role' => 'manajer',
                'force_change_password' => false,
                'is_active' => true,
            ]
        );
    }
}
