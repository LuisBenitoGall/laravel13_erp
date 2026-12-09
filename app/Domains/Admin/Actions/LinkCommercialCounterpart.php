<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\CommercialLinkRole;
use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CustomerProvider;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Vincula la Company de sesión con una contraparte (existente o tutelada nueva) en un
 * `CustomerProvider` y, opcionalmente, crea la fila de sentido inverso en la misma TX.
 *
 * Circuito empresa–empresa: `b2b=true`, `b2c=false`, `pricing_mode=none` (sin pricing en Create).
 * Si el vínculo existía soft-deleted (unique DB provider+customer) se restaura con defaults.
 */
class LinkCommercialCounterpart
{
    public function __construct(
        private readonly CreateTutoredCompany $createTutoredCompany,
        private readonly CurrentCompany $currentCompany,
    ) {}

    /**
     * @param  array{name: string, tradename?: string|null, nif: string}|null  $newCompany
     */
    public function handle(
        CommercialLinkRole $role,
        ?int $counterpartId,
        ?array $newCompany = null,
        bool $alsoInverse = false,
    ): CustomerProvider {
        return DB::transaction(function () use ($role, $counterpartId, $newCompany, $alsoInverse): CustomerProvider {
            $field = $role === CommercialLinkRole::Customer ? 'customer_id' : 'provider_id';
            $sessionId = $this->currentCompany->id();

            if ($sessionId === null) {
                throw ValidationException::withMessages([$field => __('empresa_sin_sesion')]);
            }

            if (($counterpartId === null) === ($newCompany === null)) {
                throw ValidationException::withMessages([$field => __('cliente_alta_xor')]);
            }

            $session = Company::query()->findOrFail($sessionId);
            $counterpart = $counterpartId !== null
                ? Company::query()->findOrFail($counterpartId)
                : $this->createTutoredCompany->handle($newCompany ?? [], $session);

            if ($counterpart->is($session)) {
                throw ValidationException::withMessages([$field => __('cliente_no_puede_ser_empresa_sesion')]);
            }

            [$main, $created] = $this->ensureRow($role, $session, $counterpart);

            if (! $created) {
                throw ValidationException::withMessages([$field => __('cliente_vinculo_duplicado')]);
            }

            if ($alsoInverse) {
                $this->ensureRow($role->inverse(), $session, $counterpart);
            }

            return $main->refresh();
        });
    }

    /**
     * Crea (o restaura) la fila del rol indicado; `false` si ya existía viva.
     *
     * @return array{0: CustomerProvider, 1: bool}
     */
    private function ensureRow(CommercialLinkRole $role, Company $session, Company $counterpart): array
    {
        [$providerId, $customerId] = $role === CommercialLinkRole::Customer
            ? [$session->id, $counterpart->id]
            : [$counterpart->id, $session->id];

        $existing = CustomerProvider::query()
            ->withoutGlobalScope('company')
            ->withTrashed()
            ->where('provider_id', $providerId)
            ->where('customer_id', $customerId)
            ->first();

        if ($existing !== null && ! $existing->trashed()) {
            return [$existing, false];
        }

        $defaults = [
            'b2b' => true,
            'b2c' => false,
            'pricing_mode' => CustomerPricingMode::None,
            'discount_rates' => [],
            'margin_rate' => null,
        ];

        if ($existing !== null) {
            $existing->restore();
            $existing->forceFill($defaults)->save();

            return [$existing, true];
        }

        $row = CustomerProvider::query()->create([
            'provider_id' => $providerId,
            'customer_id' => $customerId,
            ...$defaults,
        ]);

        return [$row, true];
    }
}
