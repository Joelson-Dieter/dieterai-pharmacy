<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_deposits', function (Blueprint $table) {
            $table->id();

            $table->string('deposit_number', 50)->unique();

            $table->date('deposit_date');

            // Account receiving the deposited cash.
            $table->foreignId('destination_account_id')
                ->constrained('accounts')
                ->restrictOnDelete();

            // Optional account from which the cash was taken.
            $table->foreignId('source_account_id')
                ->nullable()
                ->constrained('accounts')
                ->restrictOnDelete();

            $table->decimal('amount', 15, 2);

            $table->string('reference_number', 100)->nullable();

            // cash_on_hand, other_receipts, unspecified
            $table->string('source_type', 30)->default('unspecified');

            // draft, confirmed, cancelled
            $table->string('status', 20)->default('draft');

            $table->text('description')->nullable();

            // Optional attachment path for deposit slips.
            $table->string('attachment_path')->nullable();

            // Journal entry created when the deposit is confirmed.
            $table->foreignId('journal_entry_id')
                ->nullable()
                ->constrained('journal_entries')
                ->restrictOnDelete();

            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('confirmed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('confirmed_at')->nullable();

            $table->timestamp('cancelled_at')->nullable();

            $table->text('cancellation_reason')->nullable();

            $table->timestamps();

            $table->index(['deposit_date', 'status']);

            $table->index([
                'destination_account_id',
                'deposit_date'
            ]);

            $table->index([
                'source_type',
                'deposit_date'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_deposits');
    }
};
