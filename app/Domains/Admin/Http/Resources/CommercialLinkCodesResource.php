<?php

namespace App\Domains\Admin\Http\Resources;

use App\Domains\Admin\Enums\CommercialLinkCodeSide;
use App\Domains\Admin\Models\CustomerProvider;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Códigos bilaterales del vínculo para el Edit de Cliente / Proveedor. `emitted` = la
 * mitad tiene FK de patrón (RO); `pattern_name` solo informativo.
 *
 * @mixin CustomerProvider
 */
class CommercialLinkCodesResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'customer' => $this->side(CommercialLinkCodeSide::Customer),
            'provider' => $this->side(CommercialLinkCodeSide::Provider),
        ];
    }

    /**
     * @return array{code: string|null, legacy_code: string|null, emitted: bool, pattern_name: string|null, effective_code: string}
     */
    private function side(CommercialLinkCodeSide $side): array
    {
        /** @var CustomerProvider $link */
        $link = $this->resource;
        $pattern = $side === CommercialLinkCodeSide::Customer
            ? $link->customerNumberingPattern
            : $link->providerNumberingPattern;

        return [
            'code' => $link->getAttribute($side->codeColumn()),
            'legacy_code' => $link->getAttribute($side->legacyColumn()),
            'emitted' => $link->getAttribute($side->patternColumn()) !== null,
            'pattern_name' => $pattern?->name,
            'effective_code' => $side === CommercialLinkCodeSide::Customer
                ? $link->effectiveCustomerCode()
                : $link->effectiveProviderCode(),
        ];
    }
}
