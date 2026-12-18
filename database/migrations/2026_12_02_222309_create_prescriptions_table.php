<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();

            $table->string('prescription_number', 30)->unique();

            $table->foreignId('patient_customer_id')
                ->constrained('patients_customers')
                ->restrictOnDelete();

            $table->date('prescription_date');
            $table->date('valid_until')->nullable();

            // Prescriber information
            $table->string('prescriber_name', 150);
            $table->string('prescriber_registration_number', 100)->nullable();
            $table->string('prescriber_phone', 30)->nullable();
            $table->string('prescriber_facility', 150)->nullable();

            // Prescription classification
            $table->string('prescription_type', 50)->default('standard');
            $table->string('priority', 30)->default('normal');

            // Workflow status
            $table->string('status', 30)->default('pending_review')->index();

            // Review information
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();

            // General clinical information
            $table->text('diagnosis')->nullable();
            $table->text('clinical_notes')->nullable();
            $table->text('pharmacist_notes')->nullable();

            // Original prescription document
            $table->string('attachment_path')->nullable();
            $table->string('attachment_original_name')->nullable();

            // User who registered the prescription
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['patient_customer_id', 'prescription_date']);
            $table->index(['status', 'prescription_date']);
            $table->index(['prescription_type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescriptions');
    }
};
