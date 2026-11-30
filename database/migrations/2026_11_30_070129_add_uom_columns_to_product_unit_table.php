<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_unit', function (Blueprint $table) {
            $table->boolean('is_base')->default(false)->after('is_default');
            $table->decimal('factor_to_base', 20, 6)->default(1)->after('is_base');
        });

        // D5: preferida existente → base (factor 1); resto factor 1 temporal.
        DB::table('product_unit')->update([
            'factor_to_base' => 1,
            'is_base' => false,
        ]);

        DB::table('product_unit')
            ->where('is_default', true)
            ->update(['is_base' => true, 'factor_to_base' => 1]);
    }

    public function down(): void
    {
        Schema::table('product_unit', function (Blueprint $table) {
            $table->dropColumn(['is_base', 'factor_to_base']);
        });
    }
};
