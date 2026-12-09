<?php

namespace App\Domains\Admin\Support;

use App\Domains\Admin\Enums\CommercialLinkRole;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CustomerProvider;
use App\Models\User;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Http\Request;

/**
 * Company contraparte de un vínculo `CustomerProvider` del perímetro de sesión (tab Usuarios).
 *
 * R-TEN-10 (declarado en el design del change commercial-link-users): los usuarios listados
 * pertenecen a la contraparte, no a la sesión; la lectura se ancla al vínculo CP que el actor
 * puede actualizar (`customers.update` / `providers.update`).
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

    /** User vinculado a la contraparte; 404 si no lo está (binding acotado al vínculo). */
    public function findUser(int $userId): User
    {
        /** @var User $user */
        $user = $this->company->users()->whereKey($userId)->firstOrFail();

        return $user;
    }
}
