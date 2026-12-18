<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();

            // Expense identification
            $table->string('expense_number', 40)->unique();
            $table->date('expense_date');
            $table->date('due_date')->nullable();

            // Classification
            $table->foreignId('expense_category_id')
                ->constrained('expense_categories')
                ->restrictOnDelete();

            // Optional supplier relationship
            $table->foreignId('supplier_id')
                ->nullable()
                ->constrained('suppliers')
                ->restrictOnDelete();

            // Payee details for non-supplier expenses
            $table->string('payee_name', 180)->nullable();
            $table->string('payee_type', 30)->default('other');

            // Description and references
            $table->string('description', 255);
            $table->string('reference_number', 150)->nullable();
            $table->text('notes')->nullable();
            $table->text('internal_notes')->nullable();

            // Financial amounts
            $table->string('currency', 3)->default('KES');
            $table->decimal('exchange_rate', 15, 6)->default(1);

            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('vat_rate', 8, 4)->default(0);
            $table->decimal('vat_amount', 15, 2)->default(0);
            $table->decimal('withholding_tax_rate', 8, 4)->default(0);
            $table->decimal('withholding_tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);

            // Payment tracking
            $table->decimal('amount_paid', 15, 2)->default(0);
            $table->decimal('balance_due', 15, 2)->default(0);

            $table->string('payment_status', 30)
                ->default('unpaid')
                ->index();

            // Workflow
            $table->string('status', 30)
                ->default('draft')
                ->index();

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

            // Audit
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
            $table->index(
                ['expense_date', 'expense_category_id'],
                'expenses_date_category_index'
            );

            $table->index(
                ['status', 'expense_date'],
                'expenses_status_date_index'
            );

            $table->index(
                ['payment_status', 'due_date'],
                'expenses_payment_due_index'
            );

            $table->index('reference_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
