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
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('store_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('register_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('cashier_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();

            $table->enum('status', ['OPEN', 'CLOSED'])->default('OPEN');

            $table->unsignedInteger('opening_cash_rp')->default(0);
            $table->unsignedInteger('closing_cash_rp')->nullable();
            $table->unsignedInteger('expected_cash_rp')->nullable();
            $table->integer('difference_rp')->nullable();

            $table->timestamp('opened_at')->useCurrent();
            $table->timestamp('closed_at')->nullable();

            $table->timestamps();

            $table->index(['register_id', 'status']);
            $table->index(['store_id', 'opened_at']);
            $table->index(['cashier_id', 'opened_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
