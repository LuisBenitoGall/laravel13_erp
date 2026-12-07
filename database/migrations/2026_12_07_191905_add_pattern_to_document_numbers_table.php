<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_numbers', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'doc_type']);
        });

        Schema::table('document_numbers', function (Blueprint $table) {
            $table->foreignId('pattern_id')
                ->nullable()
                ->after('doc_type')
                ->constrained('numbering_patterns')
                ->restrictOnDelete();
            $table->string('period', 16)->nullable()->after('pattern_id');

            $table->unique(['company_id', 'doc_type', 'pattern_id', 'period'], 'document_numbers_scope_unique');
        });
    }

    public function down(): void
    {
        Schema::table('document_numbers', function (Blueprint $table) {
            $table->dropUnique('document_numbers_scope_unique');
            $table->dropConstrainedForeignId('pattern_id');
            $table->dropColumn('period');
        });

        Schema::table('document_numbers', function (Blueprint $table) {
            $table->unique(['company_id', 'doc_type']);
        });
    }
};
