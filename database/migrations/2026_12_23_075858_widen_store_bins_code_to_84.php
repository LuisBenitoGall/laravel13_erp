<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_bins', function (Blueprint $table) {
            $table->string('code', 84)->change();
        });
    }

    public function down(): void
    {
        $hasLongCodes = DB::table('store_bins')
            ->whereRaw('LENGTH(code) > 64')
            ->exists();

        if ($hasLongCodes) {
            throw new RuntimeException(
                'No se puede revertir store_bins.code a 64: hay códigos de más de 64 caracteres.',
            );
        }

        Schema::table('store_bins', function (Blueprint $table) {
            $table->string('code', 64)->change();
        });
    }
};
