<?php

namespace App\Domains\Admin\Http\Requests;

use App\Support\Table\TableRequest;

class ProviderTableRequest extends TableRequest
{
    protected array $sortable = [
        'provider_name',
        'provider_nif',
        'created_at',
    ];

    protected array $filterable = [
        'provider_name',
        'provider_nif',
        'search',
    ];

    /** @var array<string, string> */
    private const SQL_MAP = [
        'provider_name' => 'companies.name',
        'provider_nif' => 'companies.nif',
        'created_at' => 'customer_providers.created_at',
    ];

    /**
     * @return list<array{field: string, type: string, value: mixed}>
     */
    public function filters(): array
    {
        return array_map(
            static function (array $filter): array {
                $filter['field'] = self::SQL_MAP[$filter['field']] ?? $filter['field'];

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
        return array_map(
            static function (array $sort): array {
                $sort['field'] = self::SQL_MAP[$sort['field']] ?? $sort['field'];

                return $sort;
            },
            parent::sorts(),
        );
    }
}
