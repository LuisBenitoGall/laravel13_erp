<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_providers', function (Blueprint $table) {
            $table->dropColumn('margin_rate');
        });
    }

    public function down(): void
    {
        Schema::table('customer_providers', function (Blueprint $table) {
            $table->decimal('margin_rate', 20, 4)->nullable()->after('pricing_mode');
        });
    }
};
