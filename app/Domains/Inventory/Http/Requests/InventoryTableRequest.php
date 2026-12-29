<?php

namespace App\Domains\Inventory\Http\Requests;

use App\Support\Table\TableRequest;

class InventoryTableRequest extends TableRequest
{
    protected array $sortable = ['product_name', 'store_name', 'quantity', 'product_id', 'store_id'];

    protected array $filterable = ['search', 'product_name', 'store_name', 'quantity'];
}
