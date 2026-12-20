<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profit_margin_product_exclusions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('profit_margin_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('margin_rate', 8, 4);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['profit_margin_id', 'product_id', 'deleted_at'], 'pmpe_margin_product_deleted_unique');
            $table->index(['company_id', 'profit_margin_id'], 'pmpe_company_margin_index');
            $table->index(['company_id', 'product_id'], 'pmpe_company_product_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profit_margin_product_exclusions');
    }
};
