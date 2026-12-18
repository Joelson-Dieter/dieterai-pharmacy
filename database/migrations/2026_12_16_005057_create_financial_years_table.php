<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_years', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('code')->unique();

            $table->date('start_date');
            $table->date('end_date');

            // open or closed
            $table->string('status', 20)->default('open');

            // Only one financial year should be current at a time.
            $table->boolean('is_current')->default(false);

            $table->timestamp('closed_at')->nullable();

            $table->foreignId('closed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['start_date', 'end_date']);
            $table->index(['status', 'is_current']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_years');
    }
};
