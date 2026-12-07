<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('ref')->nullable()->after('name');
            $table->string('manual_ref')->nullable()->after('ref');
            $table->foreignId('numbering_pattern_id')
                ->nullable()
                ->after('manual_ref')
                ->constrained('numbering_patterns')
                ->restrictOnDelete();

            $table->unique(['company_id', 'ref', 'deleted_at'], 'products_company_ref_deleted_unique');
            $table->index(['company_id', 'manual_ref']);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique('products_company_ref_deleted_unique');
            $table->dropIndex(['company_id', 'manual_ref']);
            $table->dropConstrainedForeignId('numbering_pattern_id');
            $table->dropColumn(['ref', 'manual_ref']);
        });
    }
};
