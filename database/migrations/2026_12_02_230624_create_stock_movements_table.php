<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            // Medicine and batch
            $table->foreignId('medicine_id')
                ->constrained('medicines')
                ->restrictOnDelete();

            $table->foreignId('inventory_batch_id')
                ->constrained('inventory_batches')
                ->restrictOnDelete();

            // Movement identification
            $table->string('movement_number', 30)->unique();

            $table->string('movement_type', 40)->index();

            // Quantity tracking
            $table->decimal('quantity_before', 12, 3)->default(0);
            $table->decimal('quantity_in', 12, 3)->default(0);
            $table->decimal('quantity_out', 12, 3)->default(0);
            $table->decimal('quantity_after', 12, 3)->default(0);

            // Cost information
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('total_cost', 15, 2)->default(0);

            // Source document references
            $table->foreignId('stock_receipt_id')
                ->nullable()
                ->constrained('stock_receipts')
                ->nullOnDelete();

            $table->foreignId('stock_receipt_item_id')
                ->nullable()
                ->constrained('stock_receipt_items')
                ->nullOnDelete();

            $table->foreignId('dispensing_id')
                ->nullable()
                ->constrained('dispensings')
                ->nullOnDelete();

            $table->foreignId('dispensing_item_id')
                ->nullable()
                ->constrained('dispensing_items')
                ->nullOnDelete();

            // Additional reference for adjustments, returns and other documents
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();

            // Movement details
            $table->dateTime('movement_date');
            $table->text('description')->nullable();

            // Accountability
            $table->foreignId('performed_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Reporting indexes
            $table->index(['medicine_id', 'movement_date']);
            $table->index(['inventory_batch_id', 'movement_date']);
            $table->index(['movement_type', 'movement_date']);
            $table->index(['reference_type', 'reference_id']);
            $table->index(['stock_receipt_id']);
            $table->index(['dispensing_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
