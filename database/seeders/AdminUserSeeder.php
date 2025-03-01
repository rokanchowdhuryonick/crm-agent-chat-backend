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
        User::create([
            'name' => 'Default Admin',
            'email' => 'admin@rokanbd.cf',
            'password' => Hash::make('12345678'), // Change this to a secure password
            'role' => 'admin',
        ]);
    }
}
