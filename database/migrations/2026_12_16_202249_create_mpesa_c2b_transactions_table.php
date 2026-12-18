<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mpesa_c2b_transactions', function (Blueprint $table) {
            $table->id();

            // Safaricom receipt number; prevents duplicate callback records.
            $table->string('transaction_id', 50)->unique();

            // paybill or till
            $table->string('channel', 20)->index();

            $table->string('business_shortcode', 30)->nullable();

            // Paybill account reference, where supplied.
            $table->string('bill_reference', 100)->nullable()->index();

            $table->string('phone_number', 30)->nullable()->index();

            $table->decimal('amount', 15, 2);

            $table->timestamp('transacted_at')->nullable();

            $table->decimal('account_balance', 15, 2)->nullable();

            // A receipt may initially have no matching sale.
            $table->foreignId('pos_sale_id')
                ->nullable()
                ->constrained('pos_sales')
                ->restrictOnDelete();

            $table->foreignId('pos_sale_payment_id')
                ->nullable()
                ->constrained('pos_sale_payments')
                ->restrictOnDelete();

            // received, matched, ignored
            $table->string('reconciliation_status', 30)
                ->default('received')
                ->index();

            $table->text('reconciliation_notes')->nullable();

            // Preserve the original Safaricom callback for auditing.
            $table->json('raw_payload')->nullable();

            $table->timestamps();

            $table->index(['channel', 'transacted_at']);
            $table->index(['pos_sale_id', 'reconciliation_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mpesa_c2b_transactions');
    }
};
