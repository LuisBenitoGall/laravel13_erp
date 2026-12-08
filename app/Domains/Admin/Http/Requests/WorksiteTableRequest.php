<?php

namespace App\Domains\Admin\Http\Requests;

use App\Support\Table\TableRequest;

class WorksiteTableRequest extends TableRequest
{
    protected array $sortable = ['name', 'slug', 'billing_center', 'status', 'created_at'];

    protected array $filterable = ['name', 'slug', 'billing_center', 'status', 'search'];
}
