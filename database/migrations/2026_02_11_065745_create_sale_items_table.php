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
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('sale_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('store_product_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();

            $table->unsignedBigInteger('qty_units');
            $table->unsignedInteger('price_per_unit_rp');
            $table->unsignedInteger('cost_per_unit_rp')->nullable();
            $table->unsignedInteger('subtotal_rp');

            $table->timestamps();

            $table->index('sale_id');
            $table->index('store_product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_items');
    }
};
