<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Support\CommercialLinkCounterpart;
use App\Support\Table\TableRequest;

class CommercialLinkWorkplaceTableRequest extends TableRequest
{
    protected array $sortable = [
        'name',
        'address',
        'cp',
        'featured',
        'status',
        'created_at',
    ];

    protected array $filterable = [
        'name',
        'address',
        'cp',
        'town_name',
        'province_name',
        'country_name',
        'featured',
        'status',
        'search',
    ];

    public function authorize(): bool
    {
        return CommercialLinkCounterpart::fromRequest($this)->allowsViewWorkplaces($this->user());
    }
}
