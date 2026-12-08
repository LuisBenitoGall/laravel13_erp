<?php

namespace App\Domains\Admin\Http\Requests;

use App\Support\Table\TableRequest;

class WorksiteLocationTableRequest extends TableRequest
{
    protected array $sortable = ['address', 'cp', 'featured', 'status', 'created_at'];

    protected array $filterable = ['address_label', 'address', 'cp', 'status', 'search'];
}
