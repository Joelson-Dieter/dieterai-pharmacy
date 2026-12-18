<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_return_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('supplier_return_id')
                ->constrained('supplier_returns')
                ->cascadeOnDelete();

            $table->foreignId('medicine_id')
                ->constrained('medicines')
                ->restrictOnDelete();

            $table->foreignId('inventory_batch_id')
                ->constrained('inventory_batches')
                ->restrictOnDelete();

            // Medicine and batch snapshots
            $table->string('medicine_code', 50);
            $table->string('medicine_name', 255);
            $table->string('strength', 100)->nullable();
            $table->string('batch_number', 100);
            $table->date('expiry_date')->nullable();

            // Return quantities
            $table->decimal('quantity', 12, 3);
            $table->string('unit', 50)->nullable();

            // Financial valuation
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2)->default(0);

            // Return reason and condition
            $table->string('return_reason', 100);
            $table->string('item_condition', 50)->nullable();

            $table->text('description')->nullable();
            $table->text('notes')->nullable();

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['supplier_return_id', 'sort_order']);
            $table->index(['medicine_id', 'inventory_batch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_return_items');
    }
};
