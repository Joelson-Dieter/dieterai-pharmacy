<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_invoices', function (Blueprint $table) {
            $table->id();

            // Internal invoice identification
            $table->string('invoice_number', 40)->unique();

            // Supplier's original invoice details
            $table->foreignId('supplier_id')
                ->constrained('suppliers')
                ->restrictOnDelete();

            $table->string('supplier_invoice_number', 100);
            $table->date('invoice_date');
            $table->date('due_date')->nullable();

            // Optional GRN verification reference.
            // This does not create or update inventory.
            $table->foreignId('stock_receipt_id')
                ->nullable()
                ->constrained('stock_receipts')
                ->nullOnDelete();

            $table->string('supplier_reference', 100)->nullable();

            // Currency and exchange rate
            $table->string('currency', 3)->default('KES');
            $table->decimal('exchange_rate', 15, 6)->default(1);

            // Invoice financial totals
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('shipping_cost', 15, 2)->default(0);
            $table->decimal('other_charges', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);

            // Payment tracking. Supplier Payments will update these.
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('balance_due', 15, 2)->default(0);

            // Invoice workflow
            $table->string('status', 30)->default('draft')->index();

            // Payment status is separate from approval status.
            $table->string('payment_status', 30)
                ->default('unpaid')
                ->index();

            // Supporting documents
            $table->string('attachment_path')->nullable();
            $table->string('attachment_original_name')->nullable();

            // Additional information
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            $table->text('internal_notes')->nullable();

            // Submission and approval history
            $table->timestamp('submitted_at')->nullable();

            $table->foreignId('submitted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('approved_at')->nullable();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('approval_notes')->nullable();

            // Rejection history
            $table->timestamp('rejected_at')->nullable();

            $table->foreignId('rejected_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('rejection_reason')->nullable();

            // Cancellation history
            $table->timestamp('cancelled_at')->nullable();

            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('cancellation_reason')->nullable();

            // Audit fields
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            // Prevent duplicate supplier invoice numbers
            // for the same supplier.
            $table->unique(
                ['supplier_id', 'supplier_invoice_number'],
                'supplier_invoices_supplier_invoice_unique'
            );

            $table->index(
                ['supplier_id', 'invoice_date'],
                'supplier_invoices_supplier_date_index'
            );

            $table->index(
                ['status', 'invoice_date'],
                'supplier_invoices_status_date_index'
            );

            $table->index(
                ['due_date', 'payment_status'],
                'supplier_invoices_due_payment_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_invoices');
    }
};
