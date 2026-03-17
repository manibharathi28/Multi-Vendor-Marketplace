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
        Schema::create('vendor_orders', function (Blueprint $table) {
            $table->id();
            
            // Foreign key to orders table - belongs to main order
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            
            // Foreign key to vendor_stores table - belongs to vendor
            $table->foreignId('vendor_id')->constrained()->onDelete('cascade');
            
            // Vendor order details
            $table->decimal('subtotal', 10, 2); // Subtotal for this vendor's items
            
            // Vendor order status (independent from main order status)
            $table->enum('status', ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'])->default('pending');
            
            // Tracking information
            $table->string('tracking_number')->nullable(); // Shipping tracking number
            $table->text('notes')->nullable(); // Vendor notes for order
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index('order_id');
            $table->index('vendor_id');
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_orders');
    }
};
