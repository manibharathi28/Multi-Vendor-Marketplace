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
        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendor_stores')->onDelete('cascade');
            $table->decimal('amount', 10, 2);
            $table->date('period_start');
            $table->date('period_end');
            $table->enum('status', ['pending', 'paid', 'cancelled'])->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->json('transaction_ids')->nullable(); // Array of transaction IDs included in this payout
            $table->string('payment_method')->nullable(); // e.g., 'bank_transfer', 'paypal'
            $table->string('payment_reference')->nullable(); // Transaction reference for payment
            $table->timestamps();
            
            $table->index('vendor_id');
            $table->index('status');
            $table->index('period_start');
            $table->index('period_end');
            $table->index('paid_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payouts');
    }
};
