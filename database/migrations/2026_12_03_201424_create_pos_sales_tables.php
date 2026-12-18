<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | POS Sales
        |--------------------------------------------------------------------------
        */

        Schema::create('pos_sales', function (Blueprint $table) {
            $table->id();

            $table->string('sale_number', 50)->unique();

            $table->foreignId('pos_session_id')
                ->constrained('pos_sessions')
                ->restrictOnDelete();

            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('patients_customers')
                ->nullOnDelete();

            $table->string('sale_status', 30)->default('draft')->index();

            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);

            $table->decimal('amount_paid', 15, 2)->default(0);
            $table->decimal('balance_due', 15, 2)->default(0);

            $table->string('payment_status', 30)->default('unpaid')->index();

            $table->text('notes')->nullable();

            $table->timestamp('sold_at')->nullable()->index();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('completed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('voided_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();

            $table->timestamps();

            $table->index(['pos_session_id', 'sale_status']);
            $table->index(['customer_id', 'sold_at']);
            $table->index(['payment_status', 'sold_at']);
        });

        /*
        |--------------------------------------------------------------------------
        | POS Sale Items
        |--------------------------------------------------------------------------
        */

        Schema::create('pos_sale_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pos_sale_id')
                ->constrained('pos_sales')
                ->restrictOnDelete();

            $table->foreignId('medicine_id')
                ->constrained('medicines')
                ->restrictOnDelete();

            // Product information snapshot at the time of sale.
            $table->string('medicine_name', 255);
            $table->string('medicine_code', 100)->nullable();
            $table->string('barcode', 100)->nullable();

            $table->decimal('quantity', 12, 3);

            $table->decimal('unit_price', 15, 2);
            $table->decimal('unit_cost', 15, 2)->default(0);

            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_rate', 8, 4)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);

            $table->decimal('line_subtotal', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2)->default(0);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['pos_sale_id', 'medicine_id']);
        });

        /*
        |--------------------------------------------------------------------------
        | POS Sale Batch Allocations
        |--------------------------------------------------------------------------
        */

        Schema::create('pos_sale_batch_allocations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pos_sale_item_id')
                ->constrained('pos_sale_items')
                ->restrictOnDelete();

            $table->foreignId('inventory_batch_id')
                ->constrained('inventory_batches')
                ->restrictOnDelete();

            $table->decimal('quantity', 12, 3);

            // Cost snapshot for stock valuation and profit reporting.
            $table->decimal('unit_cost', 15, 2)->default(0);

            $table->timestamps();

            $table->index(
    ['inventory_batch_id', 'pos_sale_item_id'],
    'pos_batch_alloc_idx'
);
        });

        /*
        |--------------------------------------------------------------------------
        | POS Sale Payments
        |--------------------------------------------------------------------------
        */

        Schema::create('pos_sale_payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pos_sale_id')
                ->constrained('pos_sales')
                ->restrictOnDelete();

            $table->string('payment_number', 50)->unique();

            $table->string('payment_method', 30)->index();
            // cash, mpesa, card, bank_transfer

            $table->string('payment_status', 30)->default('pending')->index();
            // pending, completed, failed, refunded

            $table->decimal('amount', 15, 2);

            $table->string('transaction_reference', 150)->nullable();
            $table->string('provider_reference', 150)->nullable();

            $table->string('payer_reference', 100)->nullable();

            $table->timestamp('paid_at')->nullable();

            $table->text('notes')->nullable();

            $table->foreignId('received_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['payment_method', 'paid_at']);
            $table->index(['pos_sale_id', 'payment_status']);
        });

        /*
        |--------------------------------------------------------------------------
        | POS Sale Audit Logs
        |--------------------------------------------------------------------------
        */

        Schema::create('pos_sale_audit_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pos_sale_id')
                ->constrained('pos_sales')
                ->restrictOnDelete();

            $table->string('action', 100)->index();

            $table->text('description')->nullable();

            $table->json('metadata')->nullable();

            $table->foreignId('performed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('performed_at')->useCurrent();

            $table->timestamps();

            $table->index(['pos_sale_id', 'performed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_sale_audit_logs');
        Schema::dropIfExists('pos_sale_payments');
        Schema::dropIfExists('pos_sale_batch_allocations');
        Schema::dropIfExists('pos_sale_items');
        Schema::dropIfExists('pos_sales');
    }
};
