<?php

namespace App\Domains\Admin\Support;

use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Worksite;
use App\Models\User;
use App\Support\Tenancy\CurrentCompany;

/**
 * Authz pool CC×provider: solo circuito commercial-link
 * (sesión = proveedor; CC de la contraparte; manage de worksites del vínculo).
 * El dueño del CC de sesión no muta ni lista el pool de venta.
 */
final class WorksiteTariffAuthorization
{
    public static function allowsManage(?User $user, Worksite $worksite): bool
    {
        if ($user === null) {
            return false;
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
