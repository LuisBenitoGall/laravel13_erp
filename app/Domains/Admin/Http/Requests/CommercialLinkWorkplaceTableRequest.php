<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Support\CommercialLinkCounterpart;
use App\Support\Table\TableRequest;

class CommercialLinkWorkplaceTableRequest extends TableRequest
{
    public function authorize(): bool
    {
        return CommercialLinkCounterpart::fromRequest($this)->allowsViewWorkplaces($this->user());
    }
}
