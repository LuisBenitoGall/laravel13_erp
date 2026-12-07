<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('numbering_patterns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('doc_type', 32);
            $table->string('name');
            $table->string('slug', 64);
            $table->json('segments');
            $table->boolean('yearly_reset')->default(false);
            $table->boolean('is_default')->default(false);
            $table->string('status', 32);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'doc_type', 'slug', 'deleted_at'], 'numbering_patterns_company_doc_slug_unique');
            $table->index(['company_id', 'doc_type', 'status']);
            $table->index(['company_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('numbering_patterns');
    }
};
