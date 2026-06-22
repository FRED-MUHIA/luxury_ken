<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@corelix.test'],
            [
                'name' => 'CORELIX Admin',
                'phone' => '+254700000001',
                'role' => 'admin',
                'password' => Hash::make('Corelix@2024'),
            ]
        );
    }
}
