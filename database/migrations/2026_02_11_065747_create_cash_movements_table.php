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
        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('shift_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();

            $table->enum('type', ['IN', 'OUT']);
            $table->unsignedInteger('amount_rp');
            $table->text('note')->nullable();

            $table->foreignId('approved_by')->nullable()->constrained('users')
                ->cascadeOnUpdate()->nullOnDelete();

            $table->timestamps();

            $table->index(['shift_id', 'created_at']);
            $table->index(['type', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_movements');
    }
};
