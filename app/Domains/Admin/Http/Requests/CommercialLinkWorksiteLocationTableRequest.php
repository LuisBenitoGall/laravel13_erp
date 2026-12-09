<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Support\CommercialLinkCounterpart;
use App\Support\Table\TableRequest;

class CommercialLinkWorksiteLocationTableRequest extends TableRequest
{
    protected array $sortable = ['address', 'cp', 'featured', 'status', 'created_at'];

    protected array $filterable = ['address_label', 'address', 'cp', 'status', 'search'];

    public function authorize(): bool
    {
        return CommercialLinkCounterpart::fromRequest($this)->allowsViewWorksites($this->user());
    }
}
