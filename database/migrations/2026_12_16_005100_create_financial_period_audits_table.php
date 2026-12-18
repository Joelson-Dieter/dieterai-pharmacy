<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_period_audits', function (Blueprint $table) {
            $table->id();

            $table->foreignId('financial_year_id')
                ->nullable()
                ->constrained('financial_years')
                ->nullOnDelete();

            $table->foreignId('accounting_period_id')
                ->nullable()
                ->constrained('accounting_periods')
                ->nullOnDelete();

            // Examples:
            // created, opened, closed, reopened, locked, unlocked
            $table->string('action', 50);

            $table->string('previous_status', 20)->nullable();
            $table->string('new_status', 20)->nullable();

            $table->foreignId('performed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['financial_year_id', 'action']);
            $table->index(['accounting_period_id', 'action']);
            $table->index(['performed_by', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_period_audits');
    }
};
