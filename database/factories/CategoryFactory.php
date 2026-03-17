<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categories = [
            'Electronics', 'Computers', 'Laptops', 'Smartphones', 'Tablets',
            'Clothing', 'Men\'s Fashion', 'Women\'s Fashion', 'Kids\' Clothing',
            'Home & Garden', 'Furniture', 'Kitchen', 'Bedding', 'Decor',
            'Sports & Outdoors', 'Fitness', 'Camping', 'Water Sports',
            'Books & Media', 'Fiction', 'Non-Fiction', 'Educational',
            'Toys & Games', 'Board Games', 'Video Games', 'Educational Toys',
            'Health & Beauty', 'Skincare', 'Makeup', 'Personal Care',
            'Automotive', 'Car Parts', 'Accessories', 'Tools'
        ];

        return [
            'name' => fake()->randomElement($categories) . ' ' . fake()->randomNumber(2),
            'slug' => function (array $attributes) {
                return Str::slug($attributes['name']);
            },
            'description' => fake()->sentence(10),
            'parent_id' => fake()->optional(0.3, null)->numberBetween(1, 5),
            'image' => null, // Will be set manually if needed
        ];
    }
}
