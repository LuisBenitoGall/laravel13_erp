<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Worksite pasa de hijo de `customer_providers` (slice F2) a maestro Company-owned.
 * Las filas F2 no se migran (mapeo ambiguo): se desvinculan los pactados por obra
 * y se recrea la tabla vacía con el nuevo shape.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('customer_product_prices')
            ->whereNotNull('worksite_id')
            ->update(['worksite_id' => null]);

        Schema::table('customer_product_prices', function (Blueprint $table) {
            $table->dropForeign(['worksite_id']);
        });

        Schema::dropIfExists('worksites');

        Schema::create('worksites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->boolean('billing_center')->default(false);
            $table->string('status', 32);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'slug']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'name']);
        });

        Schema::table('customer_product_prices', function (Blueprint $table) {
            $table->foreign('worksite_id')->references('id')->on('worksites')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        DB::table('customer_product_prices')
            ->whereNotNull('worksite_id')
            ->update(['worksite_id' => null]);

        Schema::table('customer_product_prices', function (Blueprint $table) {
            $table->dropForeign(['worksite_id']);
        });

        Schema::dropIfExists('worksites');

        Schema::create('worksites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_provider_id')->constrained('customer_providers')->restrictOnDelete();
            $table->foreignId('provider_id')->constrained('companies')->restrictOnDelete();
            $table->string('name');
            $table->string('status', 32)->default('active');
            $table->json('discount_rates')->nullable();
            $table->decimal('margin_rate', 8, 4)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['provider_id', 'status']);
            $table->index(['customer_provider_id', 'status']);
            $table->index('deleted_at');
        });

        Schema::table('customer_product_prices', function (Blueprint $table) {
            $table->foreign('worksite_id')->references('id')->on('worksites')->restrictOnDelete();
        });
    }
};
