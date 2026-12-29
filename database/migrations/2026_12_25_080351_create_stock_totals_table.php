<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_totals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->decimal('total', 20, 3);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'product_id', 'store_id']);
            $table->index(['company_id', 'store_id']);
        });

        $latestIds = DB::table('stocks')
            ->selectRaw('MAX(id) as id')
            ->groupBy('company_id', 'product_id', 'store_id')
            ->pluck('id');

        if ($latestIds->isEmpty()) {
            return;
        }

        $rows = DB::table('stocks')->whereIn('id', $latestIds)->get();
        $now = now();

        foreach ($rows as $row) {
            DB::table('stock_totals')->insert([
                'company_id' => $row->company_id,
                'product_id' => $row->product_id,
                'store_id' => $row->store_id,
                'total' => $row->result,
                'created_by' => $row->created_by,
                'updated_by' => $row->updated_by,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_totals');
    }
};
