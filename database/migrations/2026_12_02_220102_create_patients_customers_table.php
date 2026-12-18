<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients_customers', function (Blueprint $table) {
            $table->id();

            // Identification
            $table->string('code', 30)->unique();
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();
            $table->string('last_name', 100);

            // Record classification
            $table->boolean('is_patient')->default(false)->index();
            $table->boolean('is_customer')->default(false)->index();

            // Personal details
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('national_id', 50)->nullable()->index();
            $table->string('passport_number', 50)->nullable();

            // Contact details
            $table->string('phone', 30)->nullable()->index();
            $table->string('alternative_phone', 30)->nullable();
            $table->string('email')->nullable()->index();

            // Address
            $table->string('country', 100)->default('Kenya');
            $table->string('county', 100)->nullable()->index();
            $table->string('town', 100)->nullable();
            $table->text('physical_address')->nullable();

            // Patient medical information
            $table->text('allergies')->nullable();
            $table->text('medical_notes')->nullable();

            // Emergency contact
            $table->string('emergency_contact_name', 150)->nullable();
            $table->string('emergency_contact_relationship', 100)->nullable();
            $table->string('emergency_contact_phone', 30)->nullable();

            // Insurance and SHA information
            $table->string('insurance_provider', 150)->nullable();
            $table->string('insurance_policy_number', 100)->nullable();
            $table->string('sha_number', 100)->nullable();

            // Customer account settings
            $table->boolean('allow_credit')->default(false);
            $table->decimal('credit_limit', 15, 2)->default(0);
            $table->unsignedInteger('payment_terms_days')->default(0);

            // Additional information
            $table->text('description')->nullable();
            $table->text('internal_notes')->nullable();

            // Record status
            $table->boolean('is_active')->default(true)->index();

            $table->timestamps();
            $table->softDeletes();

            // Composite indexes
            $table->index(['is_patient', 'is_active']);
            $table->index(['is_customer', 'is_active']);
            $table->index(['first_name', 'last_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients_customers');
    }
};
