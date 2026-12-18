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
        | POS Registers
        |--------------------------------------------------------------------------
        */

        Schema::create('pos_registers', function (Blueprint $table) {
            $table->id();

            $table->string('code', 30)->unique();
            $table->string('name', 100);
            $table->string('location', 150)->nullable();

            $table->text('description')->nullable();

            $table->boolean('is_active')->default(true)->index();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['is_active', 'name']);
        });

        /*
        |--------------------------------------------------------------------------
        | POS Cashier Sessions
        |--------------------------------------------------------------------------
        */

        Schema::create('pos_sessions', function (Blueprint $table) {
            $table->id();

            $table->string('session_number', 40)->unique();

            $table->foreignId('pos_register_id')
                ->constrained('pos_registers')
                ->restrictOnDelete();

            $table->string('status', 20)->default('open')->index();

            /*
             * Opening details
             */

            $table->decimal('opening_float', 15, 2)->default(0);

            $table->dateTime('opened_at');

            $table->foreignId('opened_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('opening_notes')->nullable();

            /*
             * Closing reconciliation totals.
             *
             * These are calculated by the application
             * from posted transactions and cash movements.
             */

            $table->decimal('cash_sales_total', 15, 2)->default(0);
            $table->decimal('cash_refunds_total', 15, 2)->default(0);

            $table->decimal('cash_in_total', 15, 2)->default(0);
            $table->decimal('cash_out_total', 15, 2)->default(0);

            $table->decimal('expected_cash', 15, 2)->nullable();
            $table->decimal('actual_cash', 15, 2)->nullable();

            $table->decimal('cash_variance', 15, 2)->nullable();

            $table->dateTime('closed_at')->nullable();

            $table->foreignId('closed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('closing_notes')->nullable();

            $table->timestamps();

            $table->index([
                'pos_register_id',
                'status',
            ]);

            $table->index([
                'opened_by',
                'opened_at',
            ]);

            $table->index([
                'closed_at',
                'status',
            ]);
        });

        /*
        |--------------------------------------------------------------------------
        | POS Cash Movements
        |--------------------------------------------------------------------------
        |
        | These are manual cash movements such as:
        | - Cash added to the till
        | - Cash removed from the till
        |
        | Sales and refunds will be recorded through
        | their own transaction/payment records.
        */

        Schema::create('pos_cash_movements', function (Blueprint $table) {
            $table->id();

            $table->string('movement_number', 40)->unique();

            $table->foreignId('pos_session_id')
                ->constrained('pos_sessions')
                ->restrictOnDelete();

            $table->string('movement_type', 20)->index();

            $table->decimal('amount', 15, 2);

            $table->string('reference', 100)->nullable();

            $table->text('description')->nullable();

            $table->dateTime('movement_date');

            $table->foreignId('performed_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index([
                'pos_session_id',
                'movement_date',
            ]);

            $table->index([
                'movement_type',
                'movement_date',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_cash_movements');
        Schema::dropIfExists('pos_sessions');
        Schema::dropIfExists('pos_registers');
    }
};
