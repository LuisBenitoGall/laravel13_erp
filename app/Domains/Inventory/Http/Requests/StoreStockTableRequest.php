<?php

namespace App\Domains\Inventory\Http\Requests;

use App\Support\Table\TableRequest;

class StoreStockTableRequest extends TableRequest
{
    protected array $sortable = ['result', 'quantity', 'product_id', 'store_bin_id', 'product_name', 'bin_code'];

    protected array $filterable = ['search', 'product_name', 'quantity', 'bin_code'];
}
