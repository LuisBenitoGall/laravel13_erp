<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_providers', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropForeign(['customer_company_id']);
            $table->dropUnique(['company_id', 'customer_company_id']);
            $table->dropIndex(['company_id', 'pricing_mode']);
        });

        Schema::table('customer_providers', function (Blueprint $table) {
            $table->renameColumn('company_id', 'provider_id');
            $table->renameColumn('customer_company_id', 'customer_id');
        });

        Schema::table('customer_providers', function (Blueprint $table) {
            $table->foreign('provider_id')->references('id')->on('companies')->restrictOnDelete();
            $table->foreign('customer_id')->references('id')->on('companies')->restrictOnDelete();
            $table->unique(['provider_id', 'customer_id']);
            $table->index(['provider_id', 'pricing_mode']);
        });
    }

    public function down(): void
    {
        Schema::table('customer_providers', function (Blueprint $table) {
            $table->dropForeign(['provider_id']);
            $table->dropForeign(['customer_id']);
            $table->dropUnique(['provider_id', 'customer_id']);
            $table->dropIndex(['provider_id', 'pricing_mode']);
        });

        Schema::table('customer_providers', function (Blueprint $table) {
            $table->renameColumn('provider_id', 'company_id');
            $table->renameColumn('customer_id', 'customer_company_id');
        });

        Schema::table('customer_providers', function (Blueprint $table) {
            $table->foreign('company_id')->references('id')->on('companies')->restrictOnDelete();
            $table->foreign('customer_company_id')->references('id')->on('companies')->restrictOnDelete();
            $table->unique(['company_id', 'customer_company_id']);
            $table->index(['company_id', 'pricing_mode']);
        });
    }
};
