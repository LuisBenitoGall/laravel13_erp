<?php

namespace App\Domains\Inventory\Http\Requests;

use App\Support\Table\TableRequest;

class StoreBinTableRequest extends TableRequest
{
    protected array $sortable = ['code', 'status', 'quantity', 'created_at'];

    protected array $filterable = ['code', 'status', 'quantity', 'search'];
}
