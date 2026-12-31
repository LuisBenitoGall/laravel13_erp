<?php

namespace App\Domains\Inventory\Support;

use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Actions\CreateLot;
use App\Domains\Inventory\Models\Lot;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Contrato de lote en RecordStock / TransferStock (D7).
 */
class StockLotRules
{
    public function __construct(
        private readonly CreateLot $createLot,
        private readonly StockLotAllocator $allocator,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function inboundLot(Product $product, int $companyId, array $data): Lot
    {
        $this->assertLotCodeProhibited($data);

        $lotId = $this->optionalLotId($data);
        $newCode = $this->optionalNewCode($data);

        if (! $product->batch_management) {
            if ($lotId !== null || $newCode !== null) {
                throw ValidationException::withMessages([
                    $lotId !== null ? 'lot_id' : 'new_lot_code' => __('kardex_lote_no_permitido'),
                ]);
            }

            return $this->allocator->lastCreatedOrStartup($companyId, $product->id);
        }

        if (($lotId === null) === ($newCode === null)) {
            throw ValidationException::withMessages([
                'lot_id' => __('kardex_lote_requerido'),
            ]);
        }

        if ($newCode !== null) {
            $this->assertCanCreateLot();

            return $this->createLot->handle([
                'company_id' => $companyId,
                'product_id' => $product->id,
                'code' => $newCode,
            ], errorField: 'new_lot_code');
        }

        $lot = $this->allocator->findLiveLot($product->id, (int) $lotId);

        if ($lot === null) {
            throw ValidationException::withMessages([
                'lot_id' => __('kardex_lote_no_encontrado'),
            ]);
        }

        return $lot;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function outboundLotId(Product $product, array $data): ?int
    {
        $this->assertLotCodeProhibited($data);

        $lotId = $this->optionalLotId($data);
        $newCode = $this->optionalNewCode($data);

        if (! $product->batch_management) {
            if ($lotId !== null || $newCode !== null) {
                throw ValidationException::withMessages([
                    $lotId !== null ? 'lot_id' : 'new_lot_code' => __('kardex_lote_no_permitido'),
                ]);
            }

            return null;
        }

        if ($newCode !== null) {
            throw ValidationException::withMessages([
                'new_lot_code' => __('kardex_lote_no_permitido'),
            ]);
        }

        if ($lotId === null) {
            return null;
        }

        $lot = $this->allocator->findLiveLot($product->id, $lotId);

        if ($lot === null) {
            throw ValidationException::withMessages([
                'lot_id' => __('kardex_lote_no_encontrado'),
            ]);
        }

        return $lot->id;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertLotCodeProhibited(array $data): void
    {
        if (array_key_exists('lot_code', $data) && $data['lot_code'] !== null && $data['lot_code'] !== '') {
            throw ValidationException::withMessages([
                'lot_code' => __('kardex_lote_no_permitido'),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function optionalLotId(array $data): ?int
    {
        if (! array_key_exists('lot_id', $data) || $data['lot_id'] === null || $data['lot_id'] === '') {
            return null;
        }

        return (int) $data['lot_id'];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function optionalNewCode(array $data): ?string
    {
        if (! array_key_exists('new_lot_code', $data) || $data['new_lot_code'] === null) {
            return null;
        }

        $code = LotCode::normalize($data['new_lot_code']);

        return $code === '' ? null : $code;
    }

    private function assertCanCreateLot(): void
    {
        $user = auth()->user();

        if ($user === null || ! $user->can('lots.create')) {
            throw new AuthorizationException;
        }
    }
}
