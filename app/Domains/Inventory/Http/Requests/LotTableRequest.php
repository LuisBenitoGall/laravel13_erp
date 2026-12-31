<?php

namespace App\Domains\Inventory\Http\Requests;

use App\Support\Table\TableRequest;

class LotTableRequest extends TableRequest
{
    protected array $sortable = ['product_name', 'product_ref', 'lots_count', 'id'];

    protected array $filterable = ['product_name', 'product_ref', 'search'];
}
