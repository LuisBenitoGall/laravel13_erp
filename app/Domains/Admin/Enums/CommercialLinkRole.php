<?php

namespace App\Domains\Admin\Enums;

/**
 * Rol de la contraparte respecto a la Company de sesión en un vínculo `CustomerProvider`.
 *
 * - `Customer`: la contraparte es el cliente (la sesión vende → `provider_id` = sesión).
 * - `Provider`: la contraparte es el proveedor (la sesión compra → `customer_id` = sesión).
 */
enum CommercialLinkRole: string
{
    case Customer = 'customer';
    case Provider = 'provider';

    public function inverse(): self
    {
        return match ($this) {
            self::Customer => self::Provider,
            self::Provider => self::Customer,
        };
    }
}
