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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            
            // Foreign keys - critical for ownership chain
            $table->foreignId('vendor_id')->constrained('vendor_stores')->onDelete('cascade');
            $table->foreignId('category_id')->constrained()->onDelete('restrict');
            
            // Product basic information
            $table->string('name');
            $table->string('slug')->unique(); // Unique slug for URL routing
            $table->text('description')->nullable();
            
            // Pricing
            $table->decimal('price', 10, 2); // Main price
            $table->decimal('compare_price', 10, 2)->nullable(); // Strikethrough price
            
            // Inventory
            $table->unsignedInteger('stock')->default(0);
            $table->boolean('track_stock')->default(true);
            
            // Product status
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active');
            
            // Ratings (calculated from reviews)
            $table->decimal('avg_rating', 3, 2)->default(0.00); // 0.00 to 5.00
            $table->unsignedInteger('reviews_count')->default(0);
            
            // SEO and metadata
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            
            $table->timestamps();
            
            // Critical indexes for performance and security
            $table->index('vendor_id'); // For vendor product queries
            $table->index('category_id'); // For category filtering
            $table->index('status'); // For active product filtering
            $table->index('slug'); // For URL routing
            $table->index(['status', 'vendor_id']); // For vendor active products
            $table->index(['status', 'category_id']); // For category active products
            $table->index('price'); // For price filtering
            $table->index('avg_rating'); // For rating sorting
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
