<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Semua akun memakai password "password".
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Admin CineTix',
            'email' => 'admin@admin.com',
            'phone' => '081200000000',
        ]);

        User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081211111111',
        ]);

        User::factory()->create([
            'name' => 'Siti Rahma',
            'email' => 'siti@example.com',
            'phone' => '081222222222',
        ]);
    }
}
