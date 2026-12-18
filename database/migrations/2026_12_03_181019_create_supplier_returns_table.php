<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_returns', function (Blueprint $table) {
            $table->id();

            // Return identification
            $table->string('return_number', 40)->unique();
            $table->foreignId('supplier_id')
                ->constrained('suppliers')
                ->restrictOnDelete();

            // Return details
            $table->date('return_date');
            $table->string('status', 30)->default('draft')->index();

            $table->string('supplier_reference', 100)->nullable();
            $table->string('supplier_authorisation_number', 100)->nullable();

            $table->string('return_reason', 100);
            $table->text('description')->nullable();

            // Return logistics
            $table->string('delivery_method', 50)->nullable();
            $table->string('delivery_reference', 100)->nullable();
            $table->date('expected_collection_date')->nullable();
            $table->dateTime('dispatched_at')->nullable();
            $table->dateTime('received_by_supplier_at')->nullable();

            // Return totals
            $table->decimal('total_items', 12, 3)->default(0);
            $table->decimal('total_value', 15, 2)->default(0);

            // Approval workflow
            $table->dateTime('submitted_at')->nullable();

            $table->foreignId('submitted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('approved_at')->nullable();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('approval_notes')->nullable();

            // Rejection workflow
            $table->dateTime('rejected_at')->nullable();

            $table->foreignId('rejected_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('rejection_reason')->nullable();

            // Processing workflow
            $table->dateTime('processed_at')->nullable();

            $table->foreignId('processed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Cancellation workflow
            $table->dateTime('cancelled_at')->nullable();

            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('cancellation_reason')->nullable();

            // General notes
            $table->text('notes')->nullable();
            $table->text('internal_notes')->nullable();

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

            // Reporting indexes
            $table->index(['supplier_id', 'return_date']);
            $table->index(['status', 'return_date']);
            $table->index(['return_date', 'supplier_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_returns');
    }
};
