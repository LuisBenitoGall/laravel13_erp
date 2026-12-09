<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\CommercialLinkRole;
use App\Domains\Admin\Models\CustomerProvider;

/**
 * Create proveedor (la sesión compra): fila `provider_id` = contraparte, `customer_id` = sesión.
 * Contraparte nueva = Company tutelada (vendedora en la fila sin cuenta propia).
 */
class CreateProviderLink
{
    public function __construct(private readonly LinkCommercialCounterpart $link) {}

    /**
     * @param  array{counterpart_id: int|null, new_company?: array{name: string, tradename?: string|null, nif: string}|null, also_inverse?: bool}  $data
     */
    public function handle(array $data): CustomerProvider
    {
        return $this->link->handle(
            CommercialLinkRole::Provider,
            $data['counterpart_id'],
            $data['new_company'] ?? null,
            (bool) ($data['also_inverse'] ?? false),
        );
    }
}
