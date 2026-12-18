<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_receipt_items', function (Blueprint $table) {
            $table->id();

            // Parent stock receipt
            $table->foreignId('stock_receipt_id')
                ->constrained('stock_receipts')
                ->cascadeOnDelete();

            // Medicine received
            $table->foreignId('medicine_id')
                ->constrained('medicines')
                ->restrictOnDelete();

            // Inventory batch created from this receipt
            $table->foreignId('inventory_batch_id')
                ->nullable()
                ->constrained('inventory_batches')
                ->nullOnDelete();

            // Batch information
            $table->string('batch_number', 100);
            $table->date('manufacturing_date')->nullable();
            $table->date('expiry_date');

            // Quantity information
            $table->decimal('quantity_received', 12, 3);
            $table->decimal('quantity_free', 12, 3)->default(0);
            $table->decimal('quantity_rejected', 12, 3)->default(0);

            // Pricing
            $table->decimal('unit_purchase_price', 15, 2)->default(0);
            $table->decimal('unit_selling_price', 15, 2)->default(0);

            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2)->default(0);

            // Additional information
            $table->string('quantity_unit', 50)->nullable();
            $table->text('notes')->nullable();

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            // Indexes
            $table->index(['stock_receipt_id', 'sort_order']);
            $table->index(['medicine_id', 'expiry_date']);
            $table->index('inventory_batch_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_receipt_items');
    }
};
