<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_receipts', function (Blueprint $table) {
            $table->id();

            // Receiving document identification
            $table->string('receipt_number', 30)->unique();

            // Supplier information
            $table->foreignId('supplier_id')
                ->nullable()
                ->constrained('suppliers')
                ->restrictOnDelete();

            // Supplier documents
            $table->string('supplier_invoice_number', 100)->nullable();
            $table->string('purchase_order_number', 100)->nullable();
            $table->string('delivery_note_number', 100)->nullable();

            // Receiving details
            $table->dateTime('received_at');
            $table->string('status', 30)->default('draft')->index();

            // Financial information
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);

            // Additional information
            $table->text('notes')->nullable();

            // Staff accountability
            $table->foreignId('received_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Reporting indexes
            $table->index(['supplier_id', 'received_at']);
            $table->index(['status', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_receipts');
    }
};
