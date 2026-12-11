<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_provider_profit_margins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_provider_id')->constrained('customer_providers')->restrictOnDelete();
            $table->foreignId('profit_margin_id')->constrained('profit_margins')->restrictOnDelete();
            $table->boolean('is_default')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            // Unicidad viva (cp, profit_margin) se enforce en Action; soft-deleted libera el par.
            $table->unique(
                ['customer_provider_id', 'profit_margin_id', 'deleted_at'],
                'cppm_cp_margin_deleted_unique',
            );
            $table->index(['customer_provider_id', 'is_default'], 'cppm_cp_default_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_provider_profit_margins');
    }
};
