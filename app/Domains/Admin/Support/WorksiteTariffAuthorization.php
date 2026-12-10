<?php

namespace App\Domains\Admin\Support;

use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Worksite;
use App\Models\User;
use App\Support\Tenancy\CurrentCompany;

/**
 * Authz mutación pool CC×provider: dueño del CC (WorksitePolicy) o
 * gestión commercial-link (tutora/propia) sobre la company del CC.
 */
final class WorksiteTariffAuthorization
{
    public static function allowsManage(?User $user, Worksite $worksite): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->can('update', $worksite)) {
            return true;
        }

        $sessionId = app(CurrentCompany::class)->id();

        if ($sessionId === null) {
            return false;
        }

        $link = CustomerProvider::query()
            ->where('provider_id', $sessionId)
            ->where('customer_id', $worksite->company_id)
            ->first();

        if ($link === null) {
            return false;
        }

        return CommercialLinkCounterpart::forCustomer($link)->allowsManageWorksites($user);
    }

    public static function findWorksite(int $worksiteId): Worksite
    {
        return Worksite::query()
            ->withoutGlobalScope('company')
            ->whereKey($worksiteId)
            ->firstOrFail();
    }
}
