<?php

use App\Domains\Admin\Actions\RealignMenuCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('modules')) {
            return;
        }

        app(RealignMenuCatalog::class)->handle();
    }

    public function down(): void
    {
        // Idempotente: el Module stocks se desactiva en rollback operativo, no se borra aquí.
    }
};
