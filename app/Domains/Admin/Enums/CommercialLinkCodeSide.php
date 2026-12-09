<?php

namespace App\Domains\Admin\Enums;

/**
 * Mitad de códigos de un `CustomerProvider`.
 *
 * - `Customer`: `customer_*` = cómo el proveedor (`provider_id`) identifica al cliente.
 * - `Provider`: `provider_*` = cómo el cliente (`customer_id`) identifica al proveedor.
 *
 * Cada mitad la emite (patrón) o informa (legacy) la Company de `emitterColumn()`
 * desde la ficha de su circuito. La mitad ajena se gestiona en la ficha del otro
 * circuito; no desde este Action/API.
 */
enum CommercialLinkCodeSide: string
{
    case Customer = 'customer';
    case Provider = 'provider';

    public function codeColumn(): string
    {
        return $this->value.'_code';
    }

    public function legacyColumn(): string
    {
        return 'legacy_'.$this->value.'_code';
    }

    public function patternColumn(): string
    {
        return $this->value.'_numbering_pattern_id';
    }

    /** Company que emite esta mitad y en cuyo ámbito el código es único. */
    public function emitterColumn(): string
    {
        return match ($this) {
            self::Customer => 'provider_id',
            self::Provider => 'customer_id',
        };
    }

    public function docType(): NumberingDocType
    {
        return match ($this) {
            self::Customer => NumberingDocType::Customer,
            self::Provider => NumberingDocType::Provider,
        };
    }

    public function other(): self
    {
        return match ($this) {
            self::Customer => self::Provider,
            self::Provider => self::Customer,
        };
    }
}
