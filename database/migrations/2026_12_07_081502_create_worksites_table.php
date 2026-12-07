<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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
    }

    public function down(): void
    {
        Schema::dropIfExists('worksites');
    }
};
