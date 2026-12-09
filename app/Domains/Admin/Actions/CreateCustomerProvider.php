<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\CommercialLinkRole;
use App\Domains\Admin\Models\CustomerProvider;

/**
 * Create cliente (la sesión vende): vincula Company existente o alta tutelada.
 * Sin pricing: la fila nace con `pricing_mode=none`, `b2b=true`, `b2c=false`.
 */
class CreateCustomerProvider
{
    public function __construct(private readonly LinkCommercialCounterpart $link) {}

    /**
     * @param  array{counterpart_id: int|null, new_company?: array{name: string, tradename?: string|null, nif: string}|null, also_inverse?: bool}  $data
     */
    public function handle(array $data): CustomerProvider
    {
        return $this->link->handle(
            CommercialLinkRole::Customer,
            $data['counterpart_id'],
            $data['new_company'] ?? null,
            (bool) ($data['also_inverse'] ?? false),
        );
    }
}
