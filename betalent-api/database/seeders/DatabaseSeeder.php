<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Gateway;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Users
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@betalent.tech',
            'password' => Hash::make('password'),
            'role' => 'ADMIN',
        ]);

        User::create([
            'name' => 'Manager User',
            'email' => 'manager@betalent.tech',
            'password' => Hash::make('password'),
            'role' => 'MANAGER',
        ]);

        User::create([
            'name' => 'Finance User',
            'email' => 'finance@betalent.tech',
            'password' => Hash::make('password'),
            'role' => 'FINANCE',
        ]);

        User::create([
            'name' => 'Regular User',
            'email' => 'user@betalent.tech',
            'password' => Hash::make('password'),
            'role' => 'USER',
        ]);

        // Gateways (G1 and G2 defaults)
        Gateway::create([
            'name' => 'Gateway 1',
            'is_active' => true,
            'priority' => 1,
        ]);

        Gateway::create([
            'name' => 'Gateway 2',
            'is_active' => true,
            'priority' => 2,
        ]);

        // Products
        Product::create([
            'name' => 'Premium Subscription',
            'amount' => 15000, // 150.00
        ]);

        Product::create([
            'name' => 'Standard Subscription',
            'amount' => 5000, // 50.00
        ]);
    }
}
