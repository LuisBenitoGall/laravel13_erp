<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->foreignId('tutored_by_company_id')
                ->nullable()
                ->after('parent_id')
                ->constrained('companies')
                ->nullOnDelete();
            $table->index('tutored_by_company_id');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropForeign(['tutored_by_company_id']);
            $table->dropIndex(['tutored_by_company_id']);
            $table->dropColumn('tutored_by_company_id');
        });
    }
};
