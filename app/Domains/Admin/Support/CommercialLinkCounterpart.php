<?php

namespace App\Domains\Admin\Support;

use App\Domains\Admin\Enums\CommercialLinkRole;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Workplace;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteLocation;
use App\Models\User;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Http\Request;

/**
 * Company contraparte de un vínculo `CustomerProvider` del perímetro de sesión
 * (tabs Usuarios / Centros de trabajo / Centros de coste).
 *
 * R-TEN-10 (commercial-link-users / workplaces / worksites): datos de la
 * contraparte anclados al vínculo CP del perímetro; no son CurrentCompany salvo
 * que la sesión sea esa misma company.
 *
 * - Clientes: el binding implícito ya aplica el scope `provider_id` = sesión.
 * - Proveedores: sin ese scope; se acota explícitamente por `customer_id` = sesión.
 */
final readonly class CommercialLinkCounterpart
{
    private function __construct(
        public CustomerProvider $link,
        public CommercialLinkRole $role,
        public Company $company,
    ) {}

    public static function forCustomer(CustomerProvider $link): self
    {
        $company = $link->customer()->first();
        abort_if($company === null, 404);

        return new self($link, CommercialLinkRole::Customer, $company);
    }

    public static function forProvider(int $linkId): self
    {
        $link = CustomerProvider::query()
            ->withoutGlobalScope('company')
            ->where('customer_providers.customer_id', app(CurrentCompany::class)->id())
            ->whereKey($linkId)
            ->firstOrFail();

        $company = $link->provider()->first();
        abort_if($company === null, 404);

        return new self($link, CommercialLinkRole::Provider, $company);
    }

    /** Rutas nested: `customers/{customerProvider}/users*` o `providers/{provider}/users*`. */
    public static function fromRequest(Request $request): self
    {
        $customerLink = $request->route('customerProvider');

        if ($customerLink instanceof CustomerProvider) {
            return self::forCustomer($customerLink);
        }

        $providerLinkId = $request->route('provider');
        abort_unless(is_numeric($providerLinkId), 404);

        return self::forProvider((int) $providerLinkId);
    }

    /**
     * Lectura del circuito: Policy `viewAny` / `viewAnyAsCustomer`
     * → Spatie `customers.view` / `providers.view` (D2).
     */
    public function allowsView(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $this->role === CommercialLinkRole::Customer
            ? $user->can('viewAny', $this->link)
            : $user->can('viewAnyAsCustomer', $this->link);
    }

    /** Llave A del circuito: update del vínculo comercial. */
    public function allowsUpdate(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $this->role === CommercialLinkRole::Customer
            ? $user->can('update', $this->link)
            : $user->can('updateAsCustomer', $this->link);
    }

    /** Alta / edición / detach: llave A + contraparte tutelada por la sesión. */
    public function allowsManageUsers(?User $user): bool
    {
        return $this->allowsUpdate($user) && $this->company->isTutoredByCurrentCompany();
    }

    /**
     * Lectura tab sedes / JSON table: circuito `.view` + `workplaces.view` (D2).
     * No exige `.update` (el Edit Inertia de la ficha sí puede seguir pidiendo update).
     */
    public function allowsViewWorkplaces(?User $user): bool
    {
        return $this->allowsView($user) && ($user?->can('workplaces.view') ?? false);
    }

    /**
     * Mutación sedes: update del circuito + (tutora o sesión = contraparte) +
     * al menos un permiso workplaces de mutación (CTA / row actions).
     */
    public function allowsManageWorkplaces(?User $user): bool
    {
        if ($user === null || ! $this->allowsUpdate($user) || ! $this->ownsOrTutorsCounterpart()) {
            return false;
        }

        return $user->can('workplaces.create')
            || $user->can('workplaces.update')
            || $user->can('workplaces.delete');
    }

    /** (a) tutelada por la sesión, o (b) sesión = contraparte. */
    public function ownsOrTutorsCounterpart(): bool
    {
        $sessionId = app(CurrentCompany::class)->id();

        if ($sessionId === null) {
            return false;
        }

        if ((int) $this->company->id === (int) $sessionId) {
            return true;
        }

        return $this->company->isTutoredByCurrentCompany();
    }

    /** User vinculado a la contraparte; 404 si no lo está (binding acotado al vínculo). */
    public function findUser(int $userId): User
    {
        /** @var User $user */
        $user = $this->company->users()->whereKey($userId)->firstOrFail();

        return $user;
    }

    /**
     * Workplace de la contraparte (sin BelongsToCompany de sesión); 404 si no es suyo.
     */
    public function findWorkplace(int $workplaceId): Workplace
    {
        return Workplace::query()
            ->withoutGlobalScope('company')
            ->where('company_id', $this->company->id)
            ->whereKey($workplaceId)
            ->firstOrFail();
    }

    /**
     * Lectura tab CC / JSON table: circuito `.view` + `worksites.view` (D2).
     */
    public function allowsViewWorksites(?User $user): bool
    {
        return $this->allowsView($user) && ($user?->can('worksites.view') ?? false);
    }

    /**
     * Alta CC: circuito `.update` + `worksites.create` + perímetro
     * (contraparte tutelada → cualquiera; cuenta propia → sesión = contraparte).
     */
    public function allowsCreateWorksites(?User $user): bool
    {
        if ($user === null || ! $this->allowsUpdate($user) || ! $user->can('worksites.create')) {
            return false;
        }

        if ($this->company->isTutored()) {
            return true;
        }

        return $this->isSessionCounterpart();
    }

    /**
     * Ciclo de vida CC (edit/toggle/delete): circuito `.update` + (tutora|propia)
     * + al menos update|delete de worksites.
     */
    public function allowsManageWorksites(?User $user): bool
    {
        if ($user === null || ! $this->allowsUpdate($user) || ! $this->ownsOrTutorsCounterpart()) {
            return false;
        }

        return $user->can('worksites.update') || $user->can('worksites.delete');
    }

    public function isSessionCounterpart(): bool
    {
        $sessionId = app(CurrentCompany::class)->id();

        return $sessionId !== null && (int) $this->company->id === (int) $sessionId;
    }

    /**
     * Worksite de la contraparte (sin BelongsToCompany de sesión); 404 si no es suyo.
     */
    public function findWorksite(int $worksiteId): Worksite
    {
        return Worksite::query()
            ->withoutGlobalScope('company')
            ->where('company_id', $this->company->id)
            ->whereKey($worksiteId)
            ->firstOrFail();
    }

    /**
     * Location del Worksite de la contraparte; 404 si no pertenece a ese CC.
     */
    public function findWorksiteLocation(Worksite $worksite, int $locationId): WorksiteLocation
    {
        return WorksiteLocation::query()
            ->withoutGlobalScope('company')
            ->where('worksite_id', $worksite->id)
            ->where('company_id', $this->company->id)
            ->whereKey($locationId)
            ->firstOrFail();
    }
}
