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
        Schema::create('sales', function (Blueprint $table) {
            $table->id();

            $table->foreignId('store_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('register_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('shift_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('cashier_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();

            $table->string('invoice_no', 50)->unique();
            $table->enum('status', ['COMPLETED', 'VOID', 'REFUNDED'])->default('COMPLETED');

            $table->unsignedInteger('subtotal_rp')->default(0);
            $table->unsignedInteger('discount_rp')->default(0);
            $table->unsignedInteger('tax_rp')->default(0);
            $table->unsignedInteger('total_rp')->default(0);

            $table->timestamps();

            $table->index(['store_id', 'created_at']);
            $table->index(['shift_id', 'created_at']);
            $table->index(['cashier_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
