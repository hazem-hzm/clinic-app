<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Admin',
            'email' => 'admin@clinic.com',
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
        ]);
    }
}