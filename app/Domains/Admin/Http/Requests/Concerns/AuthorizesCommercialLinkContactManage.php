<?php

namespace App\Domains\Admin\Http\Requests\Concerns;

use App\Domains\Admin\Support\CommercialLinkCounterpart;
use App\Models\User;

trait AuthorizesCommercialLinkContactManage
{
    public function authorize(): bool
    {
        return $this->counterpart()->allowsManageUsers($this->user());
    }

    protected function counterpart(): CommercialLinkCounterpart
    {
        return CommercialLinkCounterpart::fromRequest($this);
    }

    protected function contactUser(): User
    {
        return $this->counterpart()->findUser((int) $this->route('user'));
    }
}
