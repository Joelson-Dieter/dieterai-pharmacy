<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_payment_allocations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_account_payment_id')
                ->constrained('customer_account_payments')
                ->restrictOnDelete();

            $table->foreignId('pos_sale_id')
                ->constrained('pos_sales')
                ->restrictOnDelete();

            $table->decimal('amount_allocated', 15, 2);

            $table->timestamps();

            // Prevent duplicate allocation rows for the same payment and invoice.
            $table->unique(
                ['customer_account_payment_id', 'pos_sale_id'],
                'customer_payment_invoice_unique'
            );

            $table->index('pos_sale_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_payment_allocations');
    }
};
