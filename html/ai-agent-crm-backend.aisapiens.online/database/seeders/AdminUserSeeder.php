<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::firstOrCreate([
            'name' => env('ADMIN_NAME', 'Default Admin'),
            'email' => env('ADMIN_EMAIL', 'hello@rokanbd.cf'),
            'password' => Hash::make(env('ADMIN_PASSWORD', '123456789')), // Change this to a secure password
            'role' => 'admin',
        ]);
    }
}
