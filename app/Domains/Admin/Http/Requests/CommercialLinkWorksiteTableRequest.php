<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Support\CommercialLinkCounterpart;
use App\Support\Table\TableRequest;

class CommercialLinkWorksiteTableRequest extends TableRequest
{
    public function authorize(): bool
    {
        return CommercialLinkCounterpart::fromRequest($this)->allowsViewWorksites($this->user());
    }
}
