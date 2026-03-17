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
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            
            // Basic category information
            $table->string('name');
            $table->string('slug')->unique(); // Unique slug for URL routing
            $table->text('description')->nullable();
            
            // Nested category support
            $table->foreignId('parent_id')->nullable()->constrained('categories')->onDelete('cascade');
            
            // Category image
            $table->string('image')->nullable(); // Category image path
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index('slug');
            $table->index('parent_id');
            
            // Ensure unique slugs within same parent
            $table->unique(['slug', 'parent_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
