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
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->foreignId('order_item_id')->nullable()->constrained()->onDelete('cascade');
            $table->unsignedTinyInteger('rating'); // 1-5 rating
            $table->text('comment')->nullable();
            $table->boolean('is_verified_purchase')->default(false);
            $table->boolean('is_approved')->default(true); // For moderation
            $table->text('admin_notes')->nullable(); // For moderation notes
            $table->timestamps();
            
            // Critical constraints for review system
            $table->index('user_id');
            $table->index('product_id');
            $table->index('rating');
            $table->index('is_verified_purchase');
            $table->index('is_approved');
            $table->index('created_at');
            
            // One review per user per product constraint
            $table->unique(['user_id', 'product_id']);
            
            // Foreign key constraint to ensure order_item belongs to same user and product
            $table->foreign(['user_id', 'product_id', 'order_item_id'], 'review_order_item_check')
                  ->references(['user_id', 'product_id', 'id'])
                  ->on('order_items')
                  ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
