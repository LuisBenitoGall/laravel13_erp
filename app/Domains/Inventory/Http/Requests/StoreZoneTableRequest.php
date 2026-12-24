<?php

namespace App\Domains\Inventory\Http\Requests;

use App\Support\Table\TableRequest;

class StoreZoneTableRequest extends TableRequest
{
    protected array $sortable = ['code', 'name', 'created_at'];

    protected array $filterable = ['code', 'name', 'search'];
}
