<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worksite_provider_tariffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worksite_id')->constrained('worksites')->restrictOnDelete();
            $table->foreignId('provider_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('tariff_id')->constrained('tariffs')->restrictOnDelete();
            $table->boolean('is_default')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['worksite_id', 'provider_id', 'tariff_id', 'deleted_at'],
                'wpt_worksite_provider_tariff_deleted_unique',
            );
            $table->index(['worksite_id', 'provider_id', 'is_default'], 'wpt_scope_default_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('worksite_provider_tariffs');
    }
};
