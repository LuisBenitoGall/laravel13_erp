<?php

namespace App\Domains\Admin\Http\Requests;

use App\Support\Table\TableRequest;

class WorksiteTableRequest extends TableRequest
{
    protected array $sortable = [
        'name',
        'status',
        'created_at',
    ];

    protected array $filterable = [
        'name',
        'status',
        'search',
    ];

    /**
     * @return list<array{field: string, type: string, value: mixed}>
     */
    public function filters(): array
    {
        $map = [
            'name' => 'worksites.name',
            'status' => 'worksites.status',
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
            'name' => 'worksites.name',
            'status' => 'worksites.status',
            'created_at' => 'worksites.created_at',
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
