<?php

use App\Domains\Admin\Enums\UnitStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->boolean('is_default')->default(false)->after('status');
        });

        $now = now()->toDateTimeString();
        $unidad = DB::table('units')->where('slug', 'unidad')->whereNull('deleted_at')->first();

        if ($unidad === null) {
            DB::table('units')->insert([
                'name' => 'Unidad',
                'slug' => 'unidad',
                'symbol' => 'Uds',
                'status' => UnitStatus::Active->value,
                'is_default' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            DB::table('units')->where('id', $unidad->id)->update([
                'is_default' => true,
                'updated_at' => $now,
            ]);
        }

        $defaults = (int) DB::table('units')->where('is_default', true)->whereNull('deleted_at')->count();
        if ($defaults !== 1) {
            throw new RuntimeException("units.is_default backfill esperado 1, encontrado {$defaults}");
        }
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn('is_default');
        });
    }
};
