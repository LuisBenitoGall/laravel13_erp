<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worksite_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('worksite_id')->constrained('worksites')->cascadeOnDelete();
            $table->string('address');
            $table->string('cp', 16)->nullable();
            $table->foreignId('town_id')->nullable()->constrained('towns')->nullOnDelete();
            $table->boolean('featured')->default(false);
            $table->string('status', 32)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'worksite_id']);
            $table->index(['company_id', 'worksite_id', 'featured']);
            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('worksite_locations');
    }
};
