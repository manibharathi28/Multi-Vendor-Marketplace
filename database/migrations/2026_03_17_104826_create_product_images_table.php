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
        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            
            // Foreign key to products
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            
            // Image path and metadata
            $table->string('path'); // Storage path
            $table->string('alt_text')->nullable(); // Alt text for accessibility
            $table->string('title')->nullable(); // Image title
            
            // Image ordering and primary flag
            $table->boolean('is_primary')->default(false); // Primary product image
            $table->unsignedInteger('sort_order')->default(0); // Display order
            
            // Image dimensions (optional but useful)
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedInteger('size')->nullable(); // File size in bytes
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index('product_id'); // For product image queries
            $table->index(['product_id', 'is_primary']); // For finding primary image
            $table->index(['product_id', 'sort_order']); // For ordered display
            
            // Ensure only one primary image per product
            $table->unique(['product_id', 'is_primary'])->where('is_primary', true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_images');
    }
};
