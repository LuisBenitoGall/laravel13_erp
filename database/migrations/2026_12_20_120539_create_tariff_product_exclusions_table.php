<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tariff_product_exclusions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('tariff_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('discount_rate', 8, 4);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tariff_id', 'product_id', 'deleted_at'], 'tpe_tariff_product_deleted_unique');
            $table->index(['company_id', 'tariff_id'], 'tpe_company_tariff_index');
            $table->index(['company_id', 'product_id'], 'tpe_company_product_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tariff_product_exclusions');
    }
};
