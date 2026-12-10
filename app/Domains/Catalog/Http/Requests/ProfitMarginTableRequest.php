<?php

namespace App\Domains\Catalog\Http\Requests;

use App\Support\Table\TableRequest;

class ProfitMarginTableRequest extends TableRequest
{
    protected array $sortable = ['name', 'margin_rate', 'status', 'updated_at', 'created_at'];

    protected array $filterable = ['name', 'margin_rate', 'status', 'search'];
}
