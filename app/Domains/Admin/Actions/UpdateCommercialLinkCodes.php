<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\CommercialLinkCodeSide;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Services\NumberingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Códigos del vínculo desde un circuito: solo el lado propio de la sesión
 * (Mis clientes → customer_*; Mis proveedores → provider_*).
 *
 * - Emisión con patrón Active de la sesión (NumberingService) o legacy; XOR.
 * - Sin código manual suelto: `*_code` solo nace de la emisión por patrón.
 * - `clear_own_code` resetea código emitido + FK de patrón (y legacy) del lado propio.
 * - La mitad ajena no se muta desde este circuito (ficha del otro circuito).
 * - Unicidad por Company emisora (`emitterColumn`), incluidas filas soft-deleted.
 */
class UpdateCommercialLinkCodes
{
    public function __construct(
        private readonly NumberingService $numbering,
    ) {}

    /**
     * @param  array<string, string|int|bool|null>  $data
     */
    public function handle(CustomerProvider $link, CommercialLinkCodeSide $ownSide, array $data): CustomerProvider
    {
        return DB::transaction(function () use ($link, $ownSide, $data): CustomerProvider {
            /** @var CustomerProvider $row */
            $row = CustomerProvider::query()
                ->withoutGlobalScope('company')
                ->whereKey($link->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($this->wantsClear($data)) {
                $this->clearOwnSide($row, $ownSide);
            } else {
                $this->applyOwnSide($row, $ownSide, $data);
            }

            $row->save();

            return $link->refresh();
        });
    }

    /**
     * @param  array<string, string|int|bool|null>  $data
     */
    private function wantsClear(array $data): bool
    {
        return filter_var($data['clear_own_code'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    private function clearOwnSide(CustomerProvider $row, CommercialLinkCodeSide $side): void
    {
        $row->forceFill([
            $side->codeColumn() => null,
            $side->patternColumn() => null,
            $side->legacyColumn() => null,
        ]);
    }

    /**
     * @param  array<string, string|int|bool|null>  $data
     */
    private function applyOwnSide(CustomerProvider $row, CommercialLinkCodeSide $side, array $data): void
    {
        $codeKey = $side->codeColumn();
        $legacyKey = $side->legacyColumn();
        $patternKey = $side->patternColumn();

        $touched = array_key_exists($legacyKey, $data)
            || array_key_exists($patternKey, $data);

        if (! $touched) {
            return;
        }

        if ($row->getAttribute($patternKey) !== null) {
            throw ValidationException::withMessages([$codeKey => __('codigo_emitido_inmutable')]);
        }

        $patternId = isset($data[$patternKey]) ? (int) $data[$patternKey] : null;
        $legacy = array_key_exists($legacyKey, $data)
            ? self::normalize($data[$legacyKey] ?? null)
            : self::normalize($row->getAttribute($legacyKey));

        if ($patternId !== null) {
            if ($legacy !== null) {
                throw ValidationException::withMessages([$patternKey => __('codigo_xor_legacy')]);
            }

            $number = $this->numbering->next($side->docType(), $patternId);
            $this->assertUnique($row, $side, $patternKey, $codeKey, $number->formatted);

            $row->forceFill([
                $codeKey => $number->formatted,
                $patternKey => $number->patternId,
                $legacyKey => null,
            ]);

            return;
        }

        if ($legacy !== null) {
            $this->assertUnique($row, $side, $legacyKey, $legacyKey, $legacy);
        }

        $row->forceFill([
            $codeKey => null,
            $patternKey => null,
            $legacyKey => $legacy,
        ]);
    }

    private function assertUnique(
        CustomerProvider $row,
        CommercialLinkCodeSide $side,
        string $errorKey,
        string $column,
        string $value,
    ): void {
        $taken = CustomerProvider::query()
            ->withoutGlobalScope('company')
            ->withTrashed()
            ->where($side->emitterColumn(), $row->getAttribute($side->emitterColumn()))
            ->where($column, $value)
            ->whereKeyNot($row->id)
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([$errorKey => __('codigo_duplicado')]);
        }
    }

    private static function normalize(string|int|null $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
