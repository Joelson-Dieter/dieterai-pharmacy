<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_payments', function (Blueprint $table) {
            $table->id();

            // Payment identification
            $table->string('payment_number', 40)->unique();

            // Supplier
            $table->foreignId('supplier_id')
                ->constrained('suppliers')
                ->restrictOnDelete();

            // Payment details
            $table->date('payment_date');
            $table->string('payment_method', 30);
            $table->string('currency', 3)->default('KES');
            $table->decimal('exchange_rate', 15, 6)->default(1);

            // Amounts
            $table->decimal('amount', 15, 2)->default(0);
            $table->decimal('allocated_amount', 15, 2)->default(0);
            $table->decimal('unallocated_amount', 15, 2)->default(0);

            // Payment references
            $table->string('payment_reference', 150)->nullable();
            $table->string('bank_name', 150)->nullable();
            $table->string('bank_account_reference', 150)->nullable();
            $table->string('cheque_number', 100)->nullable();
            $table->date('cheque_date')->nullable();
            $table->string('mpesa_transaction_code', 100)->nullable();
            $table->string('card_reference', 150)->nullable();

            // Additional information
            $table->string('description', 255)->nullable();
            $table->text('notes')->nullable();
            $table->text('internal_notes')->nullable();

            // Payment workflow
            $table->string('status', 30)->default('draft')->index();

            $table->timestamp('posted_at')->nullable();
            $table->foreignId('posted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('void_reason')->nullable();

            // Record ownership and audit
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Search and reporting indexes
            $table->index(
                ['supplier_id', 'payment_date'],
                'supplier_payments_supplier_date_index'
            );

            $table->index(
                ['status', 'payment_date'],
                'supplier_payments_status_date_index'
            );

            $table->index(
                ['payment_method', 'payment_date'],
                'supplier_payments_method_date_index'
            );

            $table->index('payment_reference');
            $table->index('mpesa_transaction_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_payments');
    }
};
