<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_periods', function (Blueprint $table) {
            $table->id();

            $table->foreignId('financial_year_id')
                ->constrained('financial_years')
                ->restrictOnDelete();

            // Example: January 2027
            $table->string('name');

            // Period number within the financial year: 1 to 12.
            $table->unsignedTinyInteger('period_number');

            $table->date('start_date');
            $table->date('end_date');

            // open, closed or locked
            $table->string('status', 20)->default('open');

            // Closing information
            $table->timestamp('closed_at')->nullable();

            $table->foreignId('closed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Locking information
            $table->timestamp('locked_at')->nullable();

            $table->foreignId('locked_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(
                ['financial_year_id', 'period_number'],
                'accounting_period_year_number_unique'
            );

            $table->index(['start_date', 'end_date']);
            $table->index(['status', 'start_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_periods');
    }
};
