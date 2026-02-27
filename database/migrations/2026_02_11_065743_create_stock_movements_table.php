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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('store_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('store_product_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();

            $table->bigInteger('qty_units');
            $table->enum('type', ['SALE', 'PURCHASE', 'ADJUSTMENT', 'RETURN', 'TRANSFER_IN', 'TRANSFER_OUT']);

            $table->string('ref_table', 50)->nullable();
            $table->unsignedBigInteger('ref_id')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')
                ->cascadeOnUpdate()->nullOnDelete();

            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'created_at']);
            $table->index(['store_product_id', 'created_at']);
            $table->index(['type', 'created_at']);
            $table->index(['ref_table', 'ref_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
