<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_payment_allocations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('supplier_payment_id')
                ->constrained('supplier_payments')
                ->cascadeOnDelete();

            $table->foreignId('supplier_invoice_id')
                ->constrained('supplier_invoices')
                ->restrictOnDelete();

            $table->decimal('allocated_amount', 15, 2);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(
                ['supplier_payment_id', 'supplier_invoice_id'],
                'supplier_payment_invoice_unique'
            );

            $table->index(
                'supplier_invoice_id',
                'supplier_payment_allocations_invoice_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_payment_allocations');
    }
};
