<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expiry_alerts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('inventory_batch_id')
                ->constrained('inventory_batches')
                ->cascadeOnDelete();

            $table->string('alert_type', 30)->index();
            // expiring_soon, expired

            $table->date('expiry_date');
            $table->unsignedInteger('days_until_expiry')->nullable();

            $table->decimal('available_quantity', 12, 3)->default(0);
            $table->decimal('estimated_stock_value', 15, 2)->default(0);

            $table->string('status', 30)->default('open')->index();
            // open, acknowledged, resolved, dismissed

            $table->timestamp('alerted_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('acknowledged_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(
                ['inventory_batch_id', 'alert_type'],
                'expiry_alerts_batch_type_unique'
            );

            $table->index(['status', 'expiry_date']);
            $table->index(['alert_type', 'expiry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expiry_alerts');
    }
};
