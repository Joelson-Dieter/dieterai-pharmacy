<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_batches', function (Blueprint $table) {
            $table->id();

            // Medicine and supplier
            $table->foreignId('medicine_id')
                ->constrained('medicines')
                ->restrictOnDelete();

            $table->foreignId('supplier_id')
                ->nullable()
                ->constrained('suppliers')
                ->restrictOnDelete();

            // Batch identification
            $table->string('batch_number', 100);
            $table->string('barcode', 100)->nullable();

            // Manufacturing and expiry information
            $table->date('manufacturing_date')->nullable();
            $table->date('expiry_date');

            // Stock quantities
            $table->decimal('received_quantity', 12, 3)->default(0);
            $table->decimal('available_quantity', 12, 3)->default(0);
            $table->decimal('reserved_quantity', 12, 3)->default(0);

            // Batch pricing
            $table->decimal('purchase_price', 15, 2)->default(0);
            $table->decimal('selling_price', 15, 2)->default(0);

            // Receiving information
            $table->date('received_date');
            $table->string('supplier_invoice_number', 100)->nullable();
            $table->string('purchase_order_number', 100)->nullable();

            // Storage and tracking
            $table->string('storage_location', 150)->nullable();

            $table->string('status', 30)->default('active')->index();

            $table->text('notes')->nullable();

            // Audit information
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Indexes
            $table->index(['medicine_id', 'expiry_date']);
            $table->index(['supplier_id', 'received_date']);
            $table->index(['status', 'expiry_date']);
            $table->index(['medicine_id', 'status', 'expiry_date']);

            // Prevent duplicate batch numbers for the same medicine.
            $table->unique(
                ['medicine_id', 'batch_number'],
                'inventory_batches_medicine_batch_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_batches');
    }
};
