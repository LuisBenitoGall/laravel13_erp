<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Support\CommercialLinkCounterpart;
use App\Support\Table\TableRequest;

class CommercialLinkWorksiteLocationTableRequest extends TableRequest
{
    protected array $sortable = ['address', 'cp', 'featured', 'status', 'created_at'];

    protected array $filterable = [
        'address',
        'cp',
        'town_name',
        'province_name',
        'country_name',
        'status',
        'search',
    ];

    public function authorize(): bool
    {
        return CommercialLinkCounterpart::fromRequest($this)->allowsViewWorksites($this->user());
    }
}
