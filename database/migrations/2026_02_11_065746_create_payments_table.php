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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('sale_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();

            $table->enum('method', ['CASH', 'QRIS', 'TRANSFER', 'CARD', 'OTHER']);
            $table->unsignedInteger('amount_rp');
            $table->string('ref_no')->nullable();

            $table->timestamps();

            $table->index('sale_id');
            $table->index(['method', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
