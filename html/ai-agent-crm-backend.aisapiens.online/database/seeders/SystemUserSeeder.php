<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class SystemUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => env('SYSTEM_EMAIL', 'system+hello@rokanbd.cf')],
            [
                'name' => 'System',
                'password' => Hash::make('123456789'),
                'role' => 'system',
            ]
        );
    }
}
