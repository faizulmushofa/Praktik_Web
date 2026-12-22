<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed default users for JWT API testing.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'User Kopi Anom',
                'phone' => '081234567890',
                'role' => 'pelanggan',
                'password' => 'password',
            ],
        );

        User::updateOrCreate(
            ['email' => 'admin@kopianom.id'],
            [
                'name' => 'Roaster Kopi Anom',
                'phone' => '081298765432',
                'role' => 'petani',
                'password' => 'password',
            ],
        );
    }
}
