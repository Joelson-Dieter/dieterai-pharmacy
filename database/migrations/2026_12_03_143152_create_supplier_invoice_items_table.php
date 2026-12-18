<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_invoice_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('supplier_invoice_id')
                ->constrained('supplier_invoices')
                ->cascadeOnDelete();

            // Line classification
            $table->string('item_type', 30)->default('medicine')->index();

            // Optional medicine catalogue reference
            $table->foreignId('medicine_id')
                ->nullable()
                ->constrained('medicines')
                ->restrictOnDelete();

            // Historical item details
            $table->string('medicine_code', 50)->nullable();
            $table->string('item_name', 255);
            $table->string('description')->nullable();
            $table->string('strength', 100)->nullable();
            $table->string('unit', 50)->nullable();

            // Quantity and pricing
            $table->decimal('quantity', 12, 3)->default(1);
            $table->decimal('unit_price', 15, 2)->default(0);

            // Discount
            $table->decimal('discount_percentage', 8, 3)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);

            // VAT / tax
            $table->string('tax_name', 50)->nullable();
            $table->decimal('tax_rate', 8, 3)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);

            // Calculated amounts
            $table->decimal('line_subtotal', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2)->default(0);

            // Optional reference for supplier documentation
            $table->string('supplier_item_reference', 100)->nullable();

            $table->unsignedInteger('sort_order')->default(0);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(
                ['supplier_invoice_id', 'sort_order'],
                'supplier_invoice_items_order_index'
            );

            $table->index(
                ['medicine_id', 'supplier_invoice_id'],
                'supplier_invoice_items_medicine_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_invoice_items');
    }
};
