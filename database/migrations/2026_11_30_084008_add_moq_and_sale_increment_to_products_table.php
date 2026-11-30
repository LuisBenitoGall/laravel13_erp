<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('moq', 20, 2)->default('1.00')->after('family_id');
            $table->decimal('sale_increment', 20, 2)->default('1.00')->after('moq');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['moq', 'sale_increment']);
        });
    }
};
