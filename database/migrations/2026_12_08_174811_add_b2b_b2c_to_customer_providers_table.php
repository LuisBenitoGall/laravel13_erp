<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_providers', function (Blueprint $table) {
            $table->boolean('b2b')->default(true)->after('customer_id');
            $table->boolean('b2c')->default(false)->after('b2b');
        });
    }

    public function down(): void
    {
        Schema::table('customer_providers', function (Blueprint $table) {
            $table->dropColumn(['b2b', 'b2c']);
        });
    }
};
