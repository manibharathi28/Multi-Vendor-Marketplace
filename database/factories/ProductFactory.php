<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Category;
use App\Models\VendorStore;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $productNames = [
            'Wireless Headphones', 'Smart Watch', 'Laptop Stand', 'USB-C Cable', 'Bluetooth Speaker',
            'Running Shoes', 'Yoga Mat', 'Water Bottle', 'Fitness Tracker', 'Sports Bag',
            'Coffee Maker', 'Toaster Oven', 'Blender', 'Air Fryer', 'Electric Kettle',
            'T-Shirt', 'Jeans', 'Sweater', 'Jacket', 'Sneakers',
            'Backpack', 'Notebook', 'Pen Set', 'Desk Lamp', 'Mouse Pad',
            'Phone Case', 'Screen Protector', 'Charging Cable', 'Power Bank', 'Wireless Charger'
        ];

        $name = fake()->randomElement($productNames) . ' ' . fake()->randomNumber(2);
        $price = fake()->randomFloat(2, 10, 500);
        $hasComparePrice = fake()->boolean(30); // 30% chance of having compare price

        return [
            'vendor_id' => VendorStore::factory(),
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => function (array $attributes) {
                return Str::slug($attributes['name']);
            },
            'description' => fake()->paragraph(3),
            'price' => $price,
            'compare_price' => $hasComparePrice ? $price * fake()->randomFloat(1, 1.2, 2.5) : null,
            'stock' => fake()->numberBetween(0, 100),
            'track_stock' => true,
            'status' => fake()->randomElement(['active', 'inactive', 'suspended']),
            'avg_rating' => fake()->randomFloat(1, 0, 5),
            'reviews_count' => fake()->numberBetween(0, 100),
            'meta_title' => function (array $attributes) {
                return $attributes['name'] . ' - Best Price Online';
            },
            'meta_description' => function (array $attributes) {
                return 'Buy ' . $attributes['name'] . ' at the best price. ' . Str::limit($attributes['description'], 150);
            },
        ];
    }

    /**
     * Indicate that the product is active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
        ]);
    }

    /**
     * Indicate that the product is in stock.
     */
    public function inStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => fake()->numberBetween(1, 100),
        ]);
    }

    /**
     * Indicate that the product is out of stock.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => 0,
        ]);
    }

    /**
     * Indicate that the product is on sale.
     */
    public function onSale(): static
    {
        return $this->state(fn (array $attributes) => [
            'compare_price' => $attributes['price'] * fake()->randomFloat(1, 1.2, 2.5),
        ]);
    }

    /**
     * Indicate that the product has high rating.
     */
    public function highRating(): static
    {
        return $this->state(fn (array $attributes) => [
            'avg_rating' => fake()->randomFloat(1, 4.0, 5.0),
            'reviews_count' => fake()->numberBetween(10, 100),
        ]);
    }
}
