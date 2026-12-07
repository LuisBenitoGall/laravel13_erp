<?php

namespace App\Domains\Catalog\Http\Requests;

use App\Support\Table\TableRequest;

class ProductTableRequest extends TableRequest
{
    protected array $sortable = ['ref', 'name', 'type', 'status', 'updated_at', 'created_at'];

    protected array $filterable = [
        'ref',
        'name',
        'type',
        'status',
        'search',
        'family_id',
        'category_id',
        'tag_id',
    ];
}
