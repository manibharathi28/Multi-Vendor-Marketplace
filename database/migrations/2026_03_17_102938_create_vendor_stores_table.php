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
        Schema::create('vendor_stores', function (Blueprint $table) {
            $table->id();
            
            // Foreign key to users table - each store belongs to one user
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            
            // Store basic information
            $table->string('name');
            $table->string('slug')->unique(); // Unique slug for URL routing
            $table->text('description')->nullable();
            
            // Store images
            $table->string('logo')->nullable(); // Store logo path
            $table->string('banner')->nullable(); // Store banner path
            
            // Store status and business logic
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->decimal('commission_rate', 5, 2)->default(10.00); // Platform commission
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index('status');
            $table->index('user_id');
            $table->index('slug');
            
            // Ensure one store per user
            $table->unique('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_stores');
    }
};
