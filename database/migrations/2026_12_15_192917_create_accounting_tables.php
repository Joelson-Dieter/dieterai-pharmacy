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
        | Chart of Accounts
        |--------------------------------------------------------------------------
        */

        Schema::create('accounts', function (Blueprint $table) {
            $table->id();

            $table->string('code', 30)->unique();
            $table->string('name');

            // asset, liability, equity, income, expense
            $table->string('account_type', 30);

            // debit or credit
            $table->string('normal_balance', 10);

            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('accounts')
                ->restrictOnDelete();

            $table->boolean('is_system')->default(false);
            $table->boolean('allow_manual_entries')->default(true);
            $table->boolean('is_active')->default(true);

            $table->text('description')->nullable();

            $table->timestamps();

            $table->index(['account_type', 'is_active']);
        });

        /*
        |--------------------------------------------------------------------------
        | Journal Entries
        |--------------------------------------------------------------------------
        */

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();

            $table->string('entry_number', 50)->unique();

            $table->date('entry_date');

            $table->string('description');

            // Examples: sale, expense, customer_payment,
            // supplier_payment, stock_adjustment, manual
            $table->string('source_type', 50)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();

            // Allows multiple accounting events for one source.
            // Example: sale recognition and subsequent payments.
            $table->string('event_key', 60)->nullable();

            // draft, posted, reversed
            $table->string('status', 20)->default('draft');

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('posted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('posted_at')->nullable();

            $table->foreignId('reversal_of_id')
                ->nullable()
                ->constrained('journal_entries')
                ->restrictOnDelete();

            $table->timestamp('reversed_at')->nullable();

            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index('entry_date');
            $table->index(['source_type', 'source_id']);
            $table->index(['status', 'entry_date']);

            $table->unique(
                ['source_type', 'source_id', 'event_key'],
                'journal_source_event_unique'
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Journal Entry Lines
        |--------------------------------------------------------------------------
        */

        Schema::create('journal_entry_lines', function (Blueprint $table) {
            $table->id();

            $table->foreignId('journal_entry_id')
                ->constrained('journal_entries')
                ->cascadeOnDelete();

            $table->foreignId('account_id')
                ->constrained('accounts')
                ->restrictOnDelete();

            $table->string('description')->nullable();

            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);

            $table->timestamps();

            $table->index(['account_id', 'journal_entry_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_entry_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('accounts');
    }
};
