<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->foreignId('lot_id')->after('product_id')->constrained('lots')->restrictOnDelete();
            $table->uuid('operation_group_id')->nullable()->after('lot_id');

            $table->index(['company_id', 'product_id', 'store_id', 'lot_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'product_id', 'store_id', 'lot_id', 'id']);
            $table->dropConstrainedForeignId('lot_id');
            $table->dropColumn('operation_group_id');
        });
    }
};
