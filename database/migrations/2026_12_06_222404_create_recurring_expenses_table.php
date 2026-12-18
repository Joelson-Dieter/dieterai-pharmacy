<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_expenses', function (Blueprint $table) {
            $table->id();

            $table->string('recurring_number', 40)->unique();

            $table->foreignId('expense_category_id')
                ->constrained('expense_categories')
                ->restrictOnDelete();

            $table->foreignId('supplier_id')
                ->nullable()
                ->constrained('suppliers')
                ->restrictOnDelete();

            $table->string('payee_name', 180)->nullable();
            $table->string('payee_type', 40)->default('other');

            $table->string('description', 255);
            $table->string('reference_number', 100)->nullable();
            $table->text('notes')->nullable();
            $table->text('internal_notes')->nullable();

            $table->string('currency', 3)->default('KES');
            $table->decimal('exchange_rate', 14, 6)->default(1);

            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('vat_rate', 8, 4)->default(0);
            $table->decimal('withholding_tax_rate', 8, 4)->default(0);

            $table->enum('frequency', [
                'weekly',
                'monthly',
                'quarterly',
                'annually',
            ]);

            $table->unsignedSmallInteger('interval_count')->default(1);

            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->date('next_generation_date');

            $table->unsignedSmallInteger('payment_due_days')->default(0);

            $table->enum('status', [
                'active',
                'paused',
                'completed',
            ])->default('active');

            $table->dateTime('last_generated_at')->nullable();
            $table->unsignedInteger('generation_count')->default(0);

            $table->dateTime('paused_at')->nullable();
            $table->dateTime('completed_at')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(
                ['status', 'next_generation_date'],
                'recurring_expenses_due_index'
            );

            $table->index(
                ['expense_category_id', 'status'],
                'recurring_expenses_category_status_index'
            );

            $table->index('supplier_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_expenses');
    }
};
