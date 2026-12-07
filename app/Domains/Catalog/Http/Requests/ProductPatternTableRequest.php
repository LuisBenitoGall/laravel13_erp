<?php

namespace App\Domains\Catalog\Http\Requests;

use App\Support\Table\TableRequest;

class ProductPatternTableRequest extends TableRequest
{
    protected array $sortable = ['name', 'status', 'is_default', 'updated_at', 'created_at'];

    protected array $filterable = ['name', 'status', 'search'];
}
