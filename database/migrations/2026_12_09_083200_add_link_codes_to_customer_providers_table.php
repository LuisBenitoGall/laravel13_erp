<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Códigos bilaterales del vínculo: `customer_*` los fija el proveedor de la fila
     * (`provider_id`) y `provider_*` el cliente (`customer_id`). NULL no colisiona en
     * los unique; las filas soft-deleted conservan su código (el vínculo se restaura).
     */
    public function up(): void
    {
        Schema::table('customer_providers', function (Blueprint $table) {
            $table->string('customer_code')->nullable()->after('b2c');
            $table->foreignId('customer_numbering_pattern_id')
                ->nullable()
                ->after('customer_code')
                ->constrained('numbering_patterns')
                ->nullOnDelete();
            $table->string('legacy_customer_code')->nullable()->after('customer_numbering_pattern_id');
            $table->string('provider_code')->nullable()->after('legacy_customer_code');
            $table->foreignId('provider_numbering_pattern_id')
                ->nullable()
                ->after('provider_code')
                ->constrained('numbering_patterns')
                ->nullOnDelete();
            $table->string('legacy_provider_code')->nullable()->after('provider_numbering_pattern_id');

            $table->unique(['provider_id', 'customer_code'], 'cp_provider_customer_code_unique');
            $table->unique(['provider_id', 'legacy_customer_code'], 'cp_provider_legacy_customer_code_unique');
            $table->unique(['customer_id', 'provider_code'], 'cp_customer_provider_code_unique');
            $table->unique(['customer_id', 'legacy_provider_code'], 'cp_customer_legacy_provider_code_unique');
        });
    }

    public function down(): void
    {
        Schema::table('customer_providers', function (Blueprint $table) {
            $table->dropUnique('cp_provider_customer_code_unique');
            $table->dropUnique('cp_provider_legacy_customer_code_unique');
            $table->dropUnique('cp_customer_provider_code_unique');
            $table->dropUnique('cp_customer_legacy_provider_code_unique');
            $table->dropConstrainedForeignId('customer_numbering_pattern_id');
            $table->dropConstrainedForeignId('provider_numbering_pattern_id');
            $table->dropColumn(['customer_code', 'legacy_customer_code', 'provider_code', 'legacy_provider_code']);
        });
    }
};
