<?php

namespace App\Domains\Admin\Http\Requests;

use App\Support\Table\TableRequest;

class NumberingPatternTableRequest extends TableRequest
{
    protected array $sortable = ['name', 'status', 'is_default', 'updated_at', 'created_at'];

    protected array $filterable = ['name', 'status', 'search'];
}
