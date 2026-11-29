<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        \App\Models\User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role' => \App\Enums\UserRole::Admin,
        ]);

        \App\Models\User::factory()->create([
            'name' => 'Customer One',
            'email' => 'customer@example.com',
            'password' => bcrypt('password'),
            'role' => \App\Enums\UserRole::Customer,
        ]);

        \App\Models\Product::factory(20)->create();
    }
}
