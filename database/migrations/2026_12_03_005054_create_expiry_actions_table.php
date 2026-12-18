<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expiry_actions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('inventory_batch_id')
                ->constrained('inventory_batches')
                ->restrictOnDelete();

            $table->foreignId('expiry_alert_id')
                ->nullable()
                ->constrained('expiry_alerts')
                ->nullOnDelete();

            $table->string('action_type', 40)->index();
            // quarantine, release, write_off, return_to_supplier,
            // destroy, mark_expired, other

            $table->decimal('quantity', 12, 3)->default(0);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('total_value', 15, 2)->default(0);

            $table->string('reason', 150);
            $table->text('description')->nullable();

            $table->string('reference_number', 50)->nullable();

            $table->timestamp('action_at');

            $table->foreignId('performed_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('approved_at')->nullable();

            $table->string('status', 30)->default('completed')->index();
            // pending, approved, rejected, completed

            $table->text('approval_notes')->nullable();

            $table->timestamps();

            $table->index(['inventory_batch_id', 'action_at']);
            $table->index(['action_type', 'action_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expiry_actions');
    }
};
