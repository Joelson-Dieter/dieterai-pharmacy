<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();

            // Parent purchase order
            $table->foreignId('purchase_order_id')
                ->constrained('purchase_orders')
                ->cascadeOnDelete();

            // Medicine being ordered
            $table->foreignId('medicine_id')
                ->constrained('medicines')
                ->restrictOnDelete();

            // Medicine details snapshot
            $table->string('medicine_code', 50);
            $table->string('medicine_name', 255);
            $table->string('strength', 100)->nullable();
            $table->string('unit', 50);

            // Ordering and delivery quantities
            $table->decimal('ordered_quantity', 12, 3);
            $table->decimal('received_quantity', 12, 3)->default(0);

            // Pricing
            $table->decimal('unit_price', 15, 2);

            // Discount
            $table->decimal('discount_percentage', 7, 3)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);

            // Tax
            $table->string('tax_name', 50)->nullable();
            $table->decimal('tax_rate', 7, 3)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);

            // Line totals
            $table->decimal('line_subtotal', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2)->default(0);

            // Delivery tracking
            $table->date('expected_delivery_date')->nullable();

            // Additional information
            $table->text('description')->nullable();
            $table->text('notes')->nullable();

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            // Indexes
            $table->index(['purchase_order_id', 'sort_order']);
            $table->index(['medicine_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_items');
    }
};
