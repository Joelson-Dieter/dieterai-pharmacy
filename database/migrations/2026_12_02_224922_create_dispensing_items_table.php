<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispensing_items', function (Blueprint $table) {
            $table->id();

            // Parent dispensing transaction
            $table->foreignId('dispensing_id')
                ->constrained('dispensings')
                ->cascadeOnDelete();

            // Medicine being issued
            $table->foreignId('medicine_id')
                ->constrained('medicines')
                ->restrictOnDelete();

            // Optional link to the prescribed item
            $table->foreignId('prescription_item_id')
                ->nullable()
                ->constrained('prescription_items')
                ->nullOnDelete();

            /*
             * Inventory batch reference.
             * The foreign key will be added when the actual
             * inventory batch table and its schema are confirmed.
             */
            $table->unsignedBigInteger('inventory_batch_id')->nullable()->index();

            // Batch traceability snapshots
            $table->string('batch_number', 100)->nullable();
            $table->date('expiry_date')->nullable();

            // Prescription and dispensing quantities
            $table->decimal('quantity_prescribed', 12, 3)->nullable();
            $table->decimal('quantity_dispensed', 12, 3);

            $table->string('quantity_unit', 50)->nullable();

            // Pricing
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2)->default(0);

            // Instructions and pharmacist notes
            $table->text('dosage_instructions')->nullable();
            $table->text('pharmacist_notes')->nullable();

            // Display order
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            // Query indexes
            $table->index(['dispensing_id', 'sort_order']);
            $table->index(['medicine_id', 'created_at']);
            $table->index(['prescription_item_id']);
            $table->index(['inventory_batch_id', 'expiry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispensing_items');
    }
};
