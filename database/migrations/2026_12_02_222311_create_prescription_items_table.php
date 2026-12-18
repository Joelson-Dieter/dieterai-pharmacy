<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescription_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('prescription_id')
                ->constrained('prescriptions')
                ->cascadeOnDelete();

            $table->foreignId('medicine_id')
                ->constrained('medicines')
                ->restrictOnDelete();

            // Prescribed dosage
            $table->string('dosage', 100);
            $table->string('frequency', 100);
            $table->string('route', 50)->nullable();

            // Treatment duration
            $table->unsignedInteger('duration_days')->nullable();

            // Prescribed quantity and unit
            $table->decimal('quantity', 12, 3);
            $table->string('quantity_unit', 50)->nullable();

            // Additional directions
            $table->text('instructions')->nullable();
            $table->unsignedInteger('refills_allowed')->default(0);

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['prescription_id', 'sort_order']);
            $table->index('medicine_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescription_items');
    }
};
