<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Category;
use App\Models\VendorStore;
use App\Models\User;
use Database\Factories\ProductFactory;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get approved vendor stores
        $vendorStores = VendorStore::approved()->get();
        
        if ($vendorStores->isEmpty()) {
            $this->command->info('No approved vendor stores found. Skipping product seeder.');
            return;
        }

        // Get categories
        $categories = Category::all();
        
        if ($categories->isEmpty()) {
            $this->command->info('No categories found. Please run CategorySeeder first.');
            return;
        }

        // Create products for each vendor store
        $vendorStores->each(function ($vendorStore) use ($categories) {
            // Create 5-15 products per vendor
            $productCount = rand(5, 15);
            
            for ($i = 0; $i < $productCount; $i++) {
                Product::factory()->create([
                    'vendor_id' => $vendorStore->id,
                    'category_id' => $categories->random()->id,
                    'status' => 'active', // Most products should be active
                ]);
            }
        });

        // Create some inactive and suspended products for testing
        $activeProducts = Product::active()->get();
        
        if ($activeProducts->isNotEmpty()) {
            // Make 10% inactive
            $inactiveCount = (int) ($activeProducts->count() * 0.1);
            $activeProducts->random($inactiveCount)->each(function ($product) {
                $product->update(['status' => 'inactive']);
            });

            // Make 5% suspended
            $suspendedCount = (int) ($activeProducts->count() * 0.05);
            $activeProducts->random($suspendedCount)->each(function ($product) {
                $product->update(['status' => 'suspended']);
            });
        }

        $this->command->info('Products seeded successfully!');
    }
}
