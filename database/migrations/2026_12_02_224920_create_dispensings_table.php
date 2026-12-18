<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispensings', function (Blueprint $table) {
            $table->id();

            // Transaction identification
            $table->string('dispensing_number', 30)->unique();
            $table->string('receipt_number', 30)->nullable()->unique();

            // Patient and prescription
            $table->foreignId('patient_customer_id')
                ->constrained('patients_customers')
                ->restrictOnDelete();

            $table->foreignId('prescription_id')
                ->nullable()
                ->constrained('prescriptions')
                ->nullOnDelete();

            // Dispensing details
            $table->dateTime('dispensed_at');
            $table->string('dispensing_type', 30)->default('prescription');
            $table->string('status', 30)->default('completed')->index();

            // Responsible pharmacist/user
            $table->foreignId('dispensed_by')
                ->constrained('users')
                ->restrictOnDelete();

            // Financial information
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);

            $table->decimal('amount_paid', 15, 2)->default(0);
            $table->decimal('balance_due', 15, 2)->default(0);

            $table->string('payment_status', 30)->default('unpaid')->index();
            $table->string('payment_method', 30)->nullable();

            // Additional transaction information
            $table->text('notes')->nullable();
            $table->text('cancellation_reason')->nullable();

            // Audit information
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Reporting indexes
            $table->index(['patient_customer_id', 'dispensed_at']);
            $table->index(['prescription_id', 'status']);
            $table->index(['dispensed_by', 'dispensed_at']);
            $table->index(['status', 'dispensed_at']);
            $table->index(['payment_status', 'dispensed_at']);
            $table->index(['dispensing_type', 'dispensed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispensings');
    }
};
