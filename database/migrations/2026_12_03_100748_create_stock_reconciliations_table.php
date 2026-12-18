<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_reconciliations', function (Blueprint $table) {
            $table->id();

            // Reconciliation identification
            $table->string('reconciliation_number', 30)->unique();
            $table->string('title', 150);

            // Reconciliation scope
            $table->string('reconciliation_type', 30)->index();

            $table->foreignId('medicine_category_id')
                ->nullable()
                ->constrained('medicine_categories')
                ->nullOnDelete();

            // Workflow
            $table->string('status', 40)
                ->default('draft')
                ->index();

            // Counting configuration
            $table->boolean('blind_count')->default(false);

            // Instructions and notes
            $table->text('description')->nullable();
            $table->text('counting_instructions')->nullable();
            $table->text('review_notes')->nullable();

            // Reconciliation dates
            $table->dateTime('started_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();

            // Link to the resulting stock adjustment
            $table->foreignId('stock_adjustment_id')
                ->nullable()
                ->unique()
                ->constrained('stock_adjustments')
                ->nullOnDelete();

            // Accountability
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('submitted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('completed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Reporting indexes
            $table->index([
                'status',
                'started_at',
            ]);

            $table->index([
                'reconciliation_type',
                'started_at',
            ]);

            $table->index([
                'created_by',
                'started_at',
            ]);

            $table->index([
                'assigned_to',
                'status',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_reconciliations');
    }
};
