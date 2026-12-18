<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicines', function (Blueprint $table) {
            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Medicine Identification
            |--------------------------------------------------------------------------
            */

            $table->string('medicine_code', 40)->unique();
            $table->string('name', 200);
            $table->string('generic_name', 200)->nullable();
            $table->string('brand_name', 150)->nullable();
            $table->string('barcode', 100)->nullable()->unique();

            /*
            |--------------------------------------------------------------------------
            | Classification
            |--------------------------------------------------------------------------
            */

            $table->foreignId('medicine_category_id')
                ->nullable()
                ->constrained('medicine_categories')
                ->nullOnDelete();

            $table->foreignId('manufacturer_id')
                ->nullable()
                ->constrained('manufacturers')
                ->nullOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Formulation and Composition
            |--------------------------------------------------------------------------
            */

            $table->string('dosage_form', 100);
            $table->string('strength', 100)->nullable();
            $table->text('active_ingredients')->nullable();
            $table->text('composition')->nullable();

            /*
            |--------------------------------------------------------------------------
            | Packaging and Units
            |--------------------------------------------------------------------------
            */

            $table->string('base_unit', 50);
            $table->string('pack_type', 100)->nullable();
            $table->string('pack_description', 150)->nullable();
            $table->unsignedInteger('units_per_pack')->default(1);

            $table->boolean('allow_individual_sale')->default(true);

            /*
            |--------------------------------------------------------------------------
            | Clinical and Regulatory Information
            |--------------------------------------------------------------------------
            */

            $table->boolean('prescription_required')->default(false);
            $table->boolean('is_controlled')->default(false);

            $table->string('storage_instructions', 255)->nullable();
            $table->text('usage_instructions')->nullable();
            $table->text('warnings')->nullable();
            $table->text('description')->nullable();

            /*
            |--------------------------------------------------------------------------
            | Standard Pricing (Default Prices)
            |--------------------------------------------------------------------------
            */

            $table->decimal('standard_purchase_price', 12, 2)->default(0);
            $table->decimal('standard_selling_price', 12, 2)->default(0);
            $table->decimal('minimum_selling_price', 12, 2)->nullable();

            /*
            |--------------------------------------------------------------------------
            | Stock Reordering Settings
            |--------------------------------------------------------------------------
            */

            $table->unsignedInteger('reorder_level')->default(0);
            $table->unsignedInteger('preferred_reorder_quantity')->default(0);

            /*
            |--------------------------------------------------------------------------
            | Record Status
            |--------------------------------------------------------------------------
            */

            $table->boolean('is_active')->default(true)->index();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Database Indexes
            |--------------------------------------------------------------------------
            */

            $table->index('name');
            $table->index('generic_name');
            $table->index('brand_name');
            $table->index('dosage_form');
            $table->index('medicine_category_id');
            $table->index('manufacturer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicines');
    }
};
