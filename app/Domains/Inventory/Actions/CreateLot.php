<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Models\Lot;
use App\Domains\Inventory\Support\LotCode;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateLot
{
    /**
     * @param  array{product_id: int, code: string, company_id?: int}  $data
     */
    public function handle(array $data, bool $systemBootstrap = false, string $errorField = 'code'): Lot
    {
        return DB::transaction(function () use ($data, $systemBootstrap, $errorField): Lot {
            $code = LotCode::normalize($data['code']);
            $productId = (int) $data['product_id'];
            $companyId = isset($data['company_id'])
                ? (int) $data['company_id']
                : (int) app(CurrentCompany::class)->id();

            $product = Product::withoutGlobalScopes()->whereKey($productId)->first();

            if ($product === null || (int) $product->company_id !== $companyId || $product->trashed()) {
                throw ValidationException::withMessages([
                    'product_id' => __('kardex_producto_no_encontrado'),
                ]);
            }

            if (! $systemBootstrap) {
                if (! $product->stock_management || ! $product->batch_management) {
                    throw ValidationException::withMessages([
                        'product_id' => __('kardex_producto_sin_lotes'),
                    ]);
                }

                LotCode::assertManual($code, $errorField);
            }

            $existing = Lot::withoutGlobalScopes()
                ->withTrashed()
                ->where('company_id', $companyId)
                ->where('product_id', $productId)
                ->whereRaw('LOWER(code) = ?', [mb_strtolower($code)])
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if ($existing->trashed()) {
                    $existing->restore();

                    return $existing;
                }

                if ($systemBootstrap) {
                    return $existing;
                }

                throw ValidationException::withMessages([
                    $errorField => __('kardex_lote_duplicado'),
                ]);
            }

            try {
                $lot = new Lot([
                    'product_id' => $productId,
                    'code' => $code,
                ]);
                $lot->company_id = $companyId;
                $lot->save();

                return $lot;
            } catch (QueryException $exception) {
                if (! $this->isUniqueViolation($exception)) {
                    throw $exception;
                }

                $raced = Lot::withoutGlobalScopes()
                    ->withTrashed()
                    ->where('company_id', $companyId)
                    ->where('product_id', $productId)
                    ->whereRaw('LOWER(code) = ?', [mb_strtolower($code)])
                    ->first();

                if ($raced !== null && $raced->trashed()) {
                    $raced->restore();

                    return $raced;
                }

                if ($raced !== null && $systemBootstrap) {
                    return $raced;
                }

                throw ValidationException::withMessages([
                    $errorField => __('kardex_lote_duplicado'),
                ]);
            }
        });
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? '');

        return $sqlState === '23000' || str_contains(strtolower($exception->getMessage()), 'unique');
    }
}
