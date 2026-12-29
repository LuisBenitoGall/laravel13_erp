<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->string('operation', 1)->nullable()->after('result');
        });

        $lines = DB::table('stocks')
            ->join('stock_movements', 'stock_movements.id', '=', 'stocks.stock_movement_id')
            ->select('stocks.id', 'stock_movements.sign')
            ->get();

        foreach ($lines as $line) {
            $operation = in_array($line->sign, ['s', 'y'], true) ? 's' : 'r';

            DB::table('stocks')->where('id', $line->id)->update(['operation' => $operation]);
        }

        Schema::table('stocks', function (Blueprint $table) {
            $table->string('operation', 1)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->dropColumn('operation');
        });
    }
};
