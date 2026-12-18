<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_adjustment_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('stock_adjustment_id')
                ->constrained('stock_adjustments')
                ->cascadeOnDelete();

            $table->foreignId('medicine_id')
                ->constrained('medicines')
                ->restrictOnDelete();

            $table->foreignId('inventory_batch_id')
                ->constrained('inventory_batches')
                ->restrictOnDelete();

            // Physical count and system balance
            $table->decimal('system_quantity', 12, 3);
            $table->decimal('counted_quantity', 12, 3);

            // Difference between physical and system stock
            $table->decimal('adjustment_quantity', 12, 3);

            // Cost valuation
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('adjustment_value', 15, 2)->default(0);

            $table->string('reason', 100)->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['stock_adjustment_id', 'medicine_id']);
            $table->index(['inventory_batch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustment_items');
    }
};
