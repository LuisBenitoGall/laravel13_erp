<?php

namespace App\Domains\Admin\Enums;

/**
 * Tipo de documento numerable (`numbering_patterns.doc_type`): `product` (ref de
 * artículo) y `customer` / `provider` (códigos del vínculo `customer_providers`).
 * Presupuesto/pedido/albarán/factura llegarán con sus changes.
 */
enum NumberingDocType: string
{
    case Product = 'product';
    case Customer = 'customer';
    case Provider = 'provider';

    /** Functionality cuyos permisos gobiernan el CRUD de patrones de este tipo. */
    public function functionalitySlug(): string
    {
        return match ($this) {
            self::Product => 'product-patterns',
            self::Customer => 'customer-patterns',
            self::Provider => 'provider-patterns',
        };
    }
}
