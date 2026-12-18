<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();

            // Supplier Identification
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('trading_name')->nullable();

            $table->string('supplier_type', 50)
                ->default('distributor')
                ->index();

            // Business Registration and Tax Information
            $table->string('registration_number', 100)->nullable()->index();
            $table->string('kra_pin', 30)->nullable()->index();

            $table->boolean('is_vat_registered')->default(false);
            $table->string('vat_number', 50)->nullable();

            // Primary Contact Information
            $table->string('contact_person')->nullable();
            $table->string('contact_designation')->nullable();
            $table->string('email')->nullable()->index();
            $table->string('phone', 30)->nullable();
            $table->string('alternative_phone', 30)->nullable();
            $table->string('website')->nullable();

            // Business Location
            $table->string('country', 100)->default('Kenya');
            $table->string('county', 100)->nullable();
            $table->string('town', 100)->nullable();
            $table->text('physical_address')->nullable();
            $table->string('postal_address')->nullable();
            $table->string('postal_code', 20)->nullable();

            // Payment Terms
            $table->unsignedInteger('payment_terms_days')->default(0);
            $table->decimal('credit_limit', 15, 2)->default(0);
            $table->string('currency', 3)->default('KES');

            $table->string('preferred_payment_method', 30)
                ->nullable();

            // Banking Information
            $table->string('bank_name')->nullable();
            $table->string('bank_branch')->nullable();
            $table->string('bank_account_name')->nullable();
            $table->string('bank_account_number')->nullable();

            // Mobile Money Information
            $table->string('mpesa_paybill', 30)->nullable();
            $table->string('mpesa_account_reference', 100)->nullable();

            $table->string('mpesa_till_number', 30)->nullable();

            // Additional Information
            $table->text('description')->nullable();
            $table->text('internal_notes')->nullable();

            // Supplier Status
            $table->boolean('is_active')->default(true)->index();

            $table->timestamps();
            $table->softDeletes();

            // Useful indexes
            $table->index(['name', 'is_active']);
            $table->index(['supplier_type', 'is_active']);
            $table->index(['country', 'county']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};
