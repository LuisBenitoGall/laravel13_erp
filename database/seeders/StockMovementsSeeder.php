<?php

namespace Database\Seeders;

use App\Domains\Admin\Enums\StockMovementSign;
use App\Domains\Admin\Enums\StockMovementStatus;
use App\Domains\Admin\Models\StockMovement;
use Illuminate\Database\Seeder;

class StockMovementsSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['acronym' => 'EM', 'name' => 'Entrada manual', 'sign' => StockMovementSign::Sum],
            ['acronym' => 'SM', 'name' => 'Salida manual', 'sign' => StockMovementSign::Subtract],
            ['acronym' => 'TA', 'name' => 'Traspaso almacén', 'sign' => StockMovementSign::Transfer],
            ['acronym' => 'DI', 'name' => 'Devolución interna', 'sign' => StockMovementSign::InternalReturn],
        ];

        foreach ($rows as $row) {
            $existing = StockMovement::withTrashed()->where('acronym', $row['acronym'])->first();

            if ($existing !== null) {
                if ($existing->trashed()) {
                    $existing->restore();
                }

                $existing->forceFill([
                    'name' => $row['name'],
                    'sign' => $row['sign'],
                    'status' => StockMovementStatus::Active,
                ])->save();

                continue;
            }

            StockMovement::query()->create([
                'acronym' => $row['acronym'],
                'name' => $row['name'],
                'sign' => $row['sign'],
                'status' => StockMovementStatus::Active,
            ]);
        }
    }
}
