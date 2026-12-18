<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();

            // Adjustment identification
            $table->string('adjustment_number', 30)->unique();

            // Adjustment classification
            $table->string('adjustment_type', 40)->index();

            $table->string('status', 30)->default('draft')->index();

            // Reason for adjustment
            $table->string('reason', 100);
            $table->text('description')->nullable();

            // Adjustment date
            $table->dateTime('adjusted_at');

            // Approval and accountability
            $table->foreignId('requested_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('approved_at')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('approval_notes')->nullable();

            $table->timestamps();

            // Reporting indexes
            $table->index(['adjustment_type', 'adjusted_at']);
            $table->index(['status', 'adjusted_at']);
            $table->index(['requested_by', 'adjusted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
    }
};
