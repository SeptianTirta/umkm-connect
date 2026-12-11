<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@umkmconnect.test'],
            [
                'name' => 'Administrator UMKM Connect',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'phone' => '081200000001',
                'email_verified_at' => now(),
            ]
        );
    }
}
