<?php

namespace App\Domains\Admin\Http\Requests;

use App\Support\Table\TableRequest;

class WorkplaceTableRequest extends TableRequest
{
    protected array $sortable = [
        'name',
        'address',
        'cp',
        'featured',
        'status',
        'created_at',
    ];

    protected array $filterable = [
        'name',
        'address',
        'cp',
        'town_name',
        'province_name',
        'country_name',
        'featured',
        'status',
        'search',
    ];
}
