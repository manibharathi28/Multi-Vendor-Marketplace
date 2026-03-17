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
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            
            // Foreign key to orders table
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            
            // Foreign key to vendor_orders table
            $table->foreignId('vendor_order_id')->constrained()->onDelete('cascade');
            
            // Foreign key to products table
            $table->foreignId('product_id')->constrained()->onDelete('restrict');
            
            // Foreign key to vendor_stores table (for vendor identification)
            $table->foreignId('vendor_id')->constrained()->onDelete('cascade');
            
            // Order item details
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 10, 2); // Price per unit when ordered
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index('order_id');
            $table->index('vendor_order_id');
            $table->index('product_id');
            $table->index('vendor_id');
            $table->index(['order_id', 'vendor_order_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
