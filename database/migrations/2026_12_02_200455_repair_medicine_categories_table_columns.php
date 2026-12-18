<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicine_categories', function (Blueprint $table) {
            if (!Schema::hasColumn('medicine_categories', 'code')) {
                $table->string('code', 30)->nullable()->unique();
            }

            if (!Schema::hasColumn('medicine_categories', 'name')) {
                $table->string('name', 150)->unique();
            }

            if (!Schema::hasColumn('medicine_categories', 'description')) {
                $table->text('description')->nullable();
            }

            if (!Schema::hasColumn('medicine_categories', 'is_active')) {
                $table->boolean('is_active')->default(true)->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('medicine_categories', function (Blueprint $table) {
            if (Schema::hasColumn('medicine_categories', 'code')) {
                $table->dropColumn('code');
            }

            if (Schema::hasColumn('medicine_categories', 'name')) {
                $table->dropColumn('name');
            }

            if (Schema::hasColumn('medicine_categories', 'description')) {
                $table->dropColumn('description');
            }

            if (Schema::hasColumn('medicine_categories', 'is_active')) {
                $table->dropColumn('is_active');
            }
        });
    }
};
