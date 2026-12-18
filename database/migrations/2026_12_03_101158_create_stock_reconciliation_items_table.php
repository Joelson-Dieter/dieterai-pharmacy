<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_reconciliation_items', function (Blueprint $table) {
            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Reconciliation and Inventory References
            |--------------------------------------------------------------------------
            */

            $table->foreignId('stock_reconciliation_id')
                ->constrained('stock_reconciliations')
                ->cascadeOnDelete();

            $table->foreignId('medicine_id')
                ->constrained('medicines')
                ->restrictOnDelete();

            $table->foreignId('inventory_batch_id')
                ->constrained('inventory_batches')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Original Batch Snapshot
            |--------------------------------------------------------------------------
            | These values preserve the inventory position when the batch
            | was added to the reconciliation.
            */

            $table->string('batch_number', 100);
            $table->date('expiry_date')->nullable();

            $table->decimal('system_available_quantity', 12, 3);
            $table->decimal('reserved_quantity', 12, 3)->default(0);
            $table->decimal('system_physical_quantity', 12, 3);

            /*
            |--------------------------------------------------------------------------
            | Physical Counting
            |--------------------------------------------------------------------------
            */

            $table->decimal('first_count_quantity', 12, 3)
                ->nullable();

            $table->decimal('recount_quantity', 12, 3)
                ->nullable();

            $table->decimal('final_count_quantity', 12, 3)
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Variance and Financial Valuation
            |--------------------------------------------------------------------------
            */

            $table->decimal('variance_quantity', 12, 3)
                ->nullable();

            $table->decimal('unit_cost', 15, 2)->default(0);

            $table->decimal('variance_value', 15, 2)
                ->default(0);

            /*
            |--------------------------------------------------------------------------
            | Counting Workflow
            |--------------------------------------------------------------------------
            */

            $table->string('count_status', 30)
                ->default('pending')
                ->index();

            $table->foreignId('counted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('counted_at')->nullable();

            $table->foreignId('recounted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('recounted_at')->nullable();

            /*
            |--------------------------------------------------------------------------
            | Variance Investigation
            |--------------------------------------------------------------------------
            */

            $table->string('variance_reason', 100)->nullable();
            $table->text('notes')->nullable();

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Indexes and Data Integrity
            |--------------------------------------------------------------------------
            */

            // A batch must appear only once in a reconciliation.
            $table->unique(
                ['stock_reconciliation_id', 'inventory_batch_id'],
                'stock_reconciliation_batch_unique'
            );

            $table->index(
                ['stock_reconciliation_id', 'count_status'],
                'reconciliation_items_status_index'
            );

            $table->index(
                ['medicine_id', 'inventory_batch_id'],
                'reconciliation_items_medicine_batch_index'
            );

            $table->index(
                ['counted_by', 'counted_at'],
                'reconciliation_items_counter_index'
            );

            $table->index(
                ['variance_quantity', 'count_status'],
                'reconciliation_items_variance_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_reconciliation_items');
    }
};
