<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create admin user
        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@marketplace.com',
            'password' => bcrypt('password'),
        ]);
        $admin->assignRole('admin');

        // Create vendor user
        $vendor = User::factory()->create([
            'name' => 'Vendor User',
            'email' => 'vendor@marketplace.com',
            'password' => bcrypt('password'),
        ]);
        $vendor->assignRole('vendor');

        // Create buyer user
        $buyer = User::factory()->create([
            'name' => 'Buyer User',
            'email' => 'buyer@marketplace.com',
            'password' => bcrypt('password'),
        ]);
        $buyer->assignRole('buyer');
    }
}
