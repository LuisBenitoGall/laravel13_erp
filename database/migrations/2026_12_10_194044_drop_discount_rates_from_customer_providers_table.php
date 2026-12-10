<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_providers', function (Blueprint $table) {
            $table->dropColumn('discount_rates');
        });
    }

    public function down(): void
    {
        Schema::table('customer_providers', function (Blueprint $table) {
            $table->json('discount_rates')->nullable()->after('pricing_mode');
        });
    }
};
