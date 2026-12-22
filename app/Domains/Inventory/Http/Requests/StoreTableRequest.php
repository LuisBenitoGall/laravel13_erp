<?php

namespace App\Domains\Inventory\Http\Requests;

use App\Support\Table\TableRequest;

class StoreTableRequest extends TableRequest
{
    protected array $sortable = ['name', 'type', 'featured', 'status', 'created_at'];

    protected array $filterable = ['name', 'type', 'featured', 'status', 'search'];
}
