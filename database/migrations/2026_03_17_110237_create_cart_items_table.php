<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            
            // Foreign key to carts table
            $table->foreignId('cart_id')->constrained()->onDelete('cascade');
            
            // Foreign key to products table
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            
            // Cart item details
            $table->unsignedInteger('quantity')->default(1);
            
            // Price snapshot - CRITICAL for preventing price changes after adding to cart
            $table->decimal('price_snapshot', 10, 2); // Price when added to cart
            $table->decimal('compare_price_snapshot', 10, 2)->nullable(); // Compare price when added
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index('cart_id');
            $table->index('product_id');
            $table->index(['cart_id', 'product_id']); // Unique combination per cart
            
            // Ensure one cart item per product per cart
            $table->unique(['cart_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cart_items');
    }
};
