<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pos_sale_items', function (Blueprint $table) {
            $table->foreignId('inventory_batch_id')
                ->nullable()
                ->after('medicine_id')
                ->constrained('inventory_batches')
                ->restrictOnDelete();

            $table->index(
                ['inventory_batch_id', 'pos_sale_id'],
                'pos_item_batch_sale_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('pos_sale_items', function (Blueprint $table) {
            $table->dropIndex('pos_item_batch_sale_idx');
            $table->dropConstrainedForeignId('inventory_batch_id');
        });
    }
};
