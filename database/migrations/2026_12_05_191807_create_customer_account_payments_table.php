<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_account_payments', function (Blueprint $table) {
            $table->id();

            $table->string('payment_number', 50)->unique();

            $table->foreignId('customer_id')
                ->constrained('patients_customers')
                ->restrictOnDelete();

            $table->foreignId('pos_session_id')
                ->nullable()
                ->constrained('pos_sessions')
                ->nullOnDelete();

            $table->string('payment_method', 30)->index();

            // cash, mpesa, card, bank_transfer, other
            $table->decimal('amount', 15, 2);

            $table->string('transaction_reference', 150)->nullable();
            $table->string('provider_reference', 150)->nullable();
            $table->string('payer_reference', 100)->nullable();

            $table->string('payment_status', 30)
                ->default('completed')
                ->index();

            // completed, pending, failed, refunded

            $table->timestamp('paid_at')->nullable();

            $table->text('notes')->nullable();

            $table->foreignId('received_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['customer_id', 'paid_at']);
            $table->index(['pos_session_id', 'paid_at']);
            $table->index(['payment_method', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_account_payments');
    }
};
