<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\NumberingDocType;
use App\Domains\Admin\Services\NumberingService;
use App\Domains\Admin\ValueObjects\DocumentNumber;
use DateTimeInterface;

/**
 * Superficie pública de numeración para otros dominios (R-DOM-03: el Service es
 * privado de Admin). Llamar dentro de la transacción de la Action consumidora
 * para que el contador se revierta si esta falla (R-BD-05).
 */
class AllocateDocumentNumber
{
    public function __construct(
        private readonly NumberingService $numbering,
    ) {}

    /**
     * @param  array{date?: DateTimeInterface}  $context
     */
    public function handle(NumberingDocType $docType, ?int $patternId = null, array $context = []): DocumentNumber
    {
        return $this->numbering->next($docType, $patternId, $context);
    }
}
