<?php

namespace App\Domains\Admin\Enums;

/**
 * Tipo de documento numerable (`numbering_patterns.doc_type`). Solo `product` en
 * este change; presupuesto/pedido/albarán/factura llegarán con sus changes.
 */
enum NumberingDocType: string
{
    case Product = 'product';

    /** Functionality cuyos permisos gobiernan el CRUD de patrones de este tipo. */
    public function functionalitySlug(): string
    {
        return match ($this) {
            self::Product => 'product-patterns',
        };
    }
}
