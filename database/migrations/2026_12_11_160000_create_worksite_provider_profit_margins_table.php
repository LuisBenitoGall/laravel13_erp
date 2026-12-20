<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worksite_provider_profit_margins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worksite_id')->constrained('worksites')->restrictOnDelete();
            $table->foreignId('provider_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('profit_margin_id')->constrained('profit_margins')->restrictOnDelete();
            $table->boolean('is_default')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['worksite_id', 'provider_id', 'profit_margin_id', 'deleted_at'],
                'wppm_ws_prov_margin_deleted_unique',
            );
            $table->index(['worksite_id', 'provider_id', 'is_default'], 'wppm_scope_default_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('worksite_provider_profit_margins');
    }
};
