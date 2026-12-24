<?php

namespace App\Domains\Admin\Http\Requests;

use App\Support\Table\TableRequest;

class StockMovementTableRequest extends TableRequest
{
    protected array $sortable = ['acronym', 'name', 'sign', 'status', 'created_at'];

    protected array $filterable = ['acronym', 'name', 'sign', 'status', 'search'];
}
