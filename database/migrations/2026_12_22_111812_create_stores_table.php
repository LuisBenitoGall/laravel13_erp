<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('slug', 64);
            $table->string('type', 32);
            $table->boolean('featured')->default(false);
            $table->string('status', 32);
            $table->string('address')->nullable();
            $table->string('cp', 16)->nullable();
            $table->foreignId('town_id')->nullable()->constrained('towns')->nullOnDelete();
            $table->decimal('length_m', 10, 3)->nullable();
            $table->decimal('width_m', 10, 3)->nullable();
            $table->decimal('height_m', 10, 3)->nullable();
            $table->decimal('usable_volume', 14, 3)->nullable();
            $table->boolean('usable_volume_manual')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'type']);
            $table->index(['company_id', 'slug']);
            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
