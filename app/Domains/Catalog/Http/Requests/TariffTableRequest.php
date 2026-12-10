<?php

namespace App\Domains\Catalog\Http\Requests;

use App\Support\Table\TableRequest;

class TariffTableRequest extends TableRequest
{
    protected array $sortable = ['name', 'discount_rate', 'status', 'updated_at', 'created_at'];

    protected array $filterable = ['name', 'discount_rate', 'status', 'search'];
}
