<?php

namespace App\Domains\Inventory\Http\Requests;

use App\Support\Table\TableRequest;

class InventoryHistoryTableRequest extends TableRequest
{
    protected array $sortable = [
        'created_at',
        'stocks.created_at',
        'store_name',
        'movement_name',
        'signed_qty',
        'quantity',
        'result',
        'stocks.result',
        'bin_code',
        'id',
        'stocks.id',
    ];

    protected array $filterable = [
        'created_at',
        'store_name',
        'movement_name',
        'bin_code',
        'quantity',
        'result',
        'search',
    ];

    /**
     * @return list<array{field: string, dir: string}>
     */
    public function sorts(): array
    {
        return array_map(function (array $item): array {
            $field = $item['field'];

            if ($field === 'created_at') {
                $field = 'stocks.created_at';
            }

            if ($field === 'id') {
                $field = 'stocks.id';
            }

            if ($field === 'quantity') {
                $field = 'signed_qty';
            }

            if ($field === 'result') {
                $field = 'stocks.result';
            }

            return [
                'field' => $field,
                'dir' => $item['dir'],
            ];
        }, parent::sorts());
    }
}
