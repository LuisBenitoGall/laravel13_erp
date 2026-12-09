<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Support\CommercialLinkCounterpart;
use App\Support\Table\TableRequest;

/** Tab Usuarios del vínculo comercial (cliente/proveedor): lectura con update del circuito. */
class CommercialLinkUserTableRequest extends TableRequest
{
    protected array $sortable = ['full_name', 'position', 'email'];

    protected array $filterable = ['full_name', 'position', 'email', 'search'];

    public function authorize(): bool
    {
        return CommercialLinkCounterpart::fromRequest($this)->allowsUpdate($this->user());
    }

    /**
     * @return list<array{field: string, type: string, value: mixed}>
     */
    public function filters(): array
    {
        $map = [
            'position' => 'user_companies.position',
            'email' => 'users.email',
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
            'full_name' => 'users.name',
            'position' => 'user_companies.position',
            'email' => 'users.email',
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
