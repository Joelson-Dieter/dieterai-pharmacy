<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();

            $table->string('name', 120);
            $table->string('code', 40)->unique();

            $table->text('description')->nullable();

            $table->enum('classification', [
                'operating_expense',
                'finance_cost',
                'stock_loss',
                'other_expense',
            ])->default('operating_expense');

            $table->boolean('is_active')->default(true);

            $table->unsignedInteger('sort_order')->default(0);

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
            $table->index('classification');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_categories');
    }
};
