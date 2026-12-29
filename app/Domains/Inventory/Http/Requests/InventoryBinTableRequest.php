<?php

namespace App\Domains\Inventory\Http\Requests;

use App\Support\Table\TableRequest;

class InventoryBinTableRequest extends TableRequest
{
    protected array $sortable = ['code', 'quantity'];

    protected array $filterable = ['code', 'quantity', 'search'];
}
