<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            // Electronics
            ['name' => 'Electronics', 'description' => 'Electronic devices and gadgets'],
            ['name' => 'Computers', 'description' => 'Laptops, desktops, and computer accessories', 'parent' => 'Electronics'],
            ['name' => 'Smartphones', 'description' => 'Mobile phones and accessories', 'parent' => 'Electronics'],
            ['name' => 'Audio', 'description' => 'Headphones, speakers, and audio equipment', 'parent' => 'Electronics'],
            
            // Clothing
            ['name' => 'Clothing', 'description' => 'Fashion and apparel for all ages'],
            ['name' => "Men's Clothing", 'description' => "Men's fashion and apparel", 'parent' => 'Clothing'],
            ['name' => "Women's Clothing", 'description' => "Women's fashion and apparel", 'parent' => 'Clothing'],
            ['name' => "Kids' Clothing", 'description' => "Children's clothing and shoes", 'parent' => 'Clothing'],
            
            // Home & Garden
            ['name' => 'Home & Garden', 'description' => 'Home improvement and garden supplies'],
            ['name' => 'Furniture', 'description' => 'Indoor and outdoor furniture', 'parent' => 'Home & Garden'],
            ['name' => 'Kitchen', 'description' => 'Kitchen appliances and cookware', 'parent' => 'Home & Garden'],
            ['name' => 'Decor', 'description' => 'Home decoration and accessories', 'parent' => 'Home & Garden'],
            
            // Sports & Outdoors
            ['name' => 'Sports & Outdoors', 'description' => 'Sports equipment and outdoor gear'],
            ['name' => 'Fitness', 'description' => 'Exercise equipment and accessories', 'parent' => 'Sports & Outdoors'],
            ['name' => 'Camping', 'description' => 'Camping and hiking equipment', 'parent' => 'Sports & Outdoors'],
            
            // Books & Media
            ['name' => 'Books & Media', 'description' => 'Books, movies, and digital media'],
            ['name' => 'Fiction', 'description' => 'Fiction books and novels', 'parent' => 'Books & Media'],
            ['name' => 'Non-Fiction', 'description' => 'Educational and reference books', 'parent' => 'Books & Media'],
        ];

        // First, create all categories
        $createdCategories = [];
        foreach ($categories as $category) {
            $createdCategory = Category::create([
                'name' => $category['name'],
                'description' => $category['description'],
                'parent_id' => null, // Will be set later for child categories
            ]);
            $createdCategories[$category['name']] = $createdCategory;
        }

        // Now set parent relationships
        foreach ($categories as $category) {
            if (isset($category['parent']) && isset($createdCategories[$category['parent']])) {
                $createdCategories[$category['name']]->update([
                    'parent_id' => $createdCategories[$category['parent']]->id
                ]);
            }
        }
    }
}
