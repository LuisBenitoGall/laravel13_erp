<?php

namespace App\Domains\Admin\Http\Requests;

use App\Support\Table\TableRequest;

class CustomerProviderTableRequest extends TableRequest
{
    protected array $sortable = [
        'customer_name',
        'pricing_mode',
        'created_at',
    ];

    protected array $filterable = [
        'customer_name',
        'pricing_mode',
        'search',
    ];

    /**
     * @return list<array{field: string, type: string, value: mixed}>
     */
    public function filters(): array
    {
        $map = [
            'customer_name' => 'companies.name',
            'pricing_mode' => 'customer_providers.pricing_mode',
        ];

        return array_map(
            static function (array $filter) use ($map): array {
                $field = $filter['field'];
                if (isset($map[$field])) {
                    $filter['field'] = $map[$field];
                }

                return $filter;
            },
            parent::filters(),
        );
    }

    /**
     * @return list<array{field: string, dir: string}>
     */
    public function sorts(): array
    {
        $map = [
            'customer_name' => 'companies.name',
            'pricing_mode' => 'customer_providers.pricing_mode',
            'created_at' => 'customer_providers.created_at',
        ];

        return array_map(
            static function (array $sort) use ($map): array {
                $field = $sort['field'];
                if (isset($map[$field])) {
                    $sort['field'] = $map[$field];
                }

                return $sort;
            },
            parent::sorts(),
        );
    }
}
