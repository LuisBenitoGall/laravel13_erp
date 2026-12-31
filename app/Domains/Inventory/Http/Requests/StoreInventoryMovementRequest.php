<?php

namespace App\Domains\Inventory\Http\Requests;

use App\Domains\Admin\Enums\StockMovementSign;
use App\Domains\Admin\Enums\StockMovementStatus;
use App\Domains\Admin\Models\StockMovement;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Enums\StoreBinStatus;
use App\Domains\Inventory\Enums\StoreStatus;
use App\Domains\Inventory\Models\Lot;
use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Support\LotCode;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreInventoryMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null || ! $user->can('create', Stock::class)) {
            return false;
        }

        if ($this->filled('new_lot_code') && ! $user->can('lots.create')) {
            return false;
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'store_id' => $this->filled('store_id') ? $this->input('store_id') : null,
            'store_bin_id' => $this->filled('store_bin_id') ? $this->input('store_bin_id') : null,
            'origin_store_id' => $this->filled('origin_store_id') ? $this->input('origin_store_id') : null,
            'destination_store_id' => $this->filled('destination_store_id') ? $this->input('destination_store_id') : null,
            'origin_store_bin_id' => $this->filled('origin_store_bin_id') ? $this->input('origin_store_bin_id') : null,
            'destination_store_bin_id' => $this->filled('destination_store_bin_id') ? $this->input('destination_store_bin_id') : null,
            'lot_id' => $this->filled('lot_id') ? $this->input('lot_id') : null,
            'new_lot_code' => $this->filled('new_lot_code') ? LotCode::normalize($this->input('new_lot_code')) : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $companyId = app(CurrentCompany::class)->id();

        return [
            'product_id' => [
                'required',
                'integer',
                Rule::exists(Product::class, 'id')
                    ->where('company_id', $companyId)
                    ->where('stock_management', true)
                    ->whereNull('deleted_at'),
            ],
            'stock_movement_id' => [
                'required',
                'integer',
                Rule::exists(StockMovement::class, 'id')
                    ->where('status', StockMovementStatus::Active->value)
                    ->whereNull('deleted_at'),
            ],
            'qty' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
            'store_id' => [
                'nullable',
                'integer',
                Rule::exists(Store::class, 'id')
                    ->where('company_id', $companyId)
                    ->where('status', StoreStatus::Active->value)
                    ->whereNull('deleted_at'),
            ],
            'store_bin_id' => [
                'nullable',
                'integer',
                Rule::exists(StoreBin::class, 'id')
                    ->where('company_id', $companyId)
                    ->where('status', StoreBinStatus::Active->value)
                    ->whereNull('deleted_at'),
            ],
            'origin_store_id' => [
                'nullable',
                'integer',
                Rule::exists(Store::class, 'id')
                    ->where('company_id', $companyId)
                    ->where('status', StoreStatus::Active->value)
                    ->whereNull('deleted_at'),
            ],
            'destination_store_id' => [
                'nullable',
                'integer',
                'different:origin_store_id',
                Rule::exists(Store::class, 'id')
                    ->where('company_id', $companyId)
                    ->where('status', StoreStatus::Active->value)
                    ->whereNull('deleted_at'),
            ],
            'origin_store_bin_id' => [
                'nullable',
                'integer',
                Rule::exists(StoreBin::class, 'id')
                    ->where('company_id', $companyId)
                    ->where('status', StoreBinStatus::Active->value)
                    ->whereNull('deleted_at'),
            ],
            'destination_store_bin_id' => [
                'nullable',
                'integer',
                Rule::exists(StoreBin::class, 'id')
                    ->where('company_id', $companyId)
                    ->where('status', StoreBinStatus::Active->value)
                    ->whereNull('deleted_at'),
            ],
            'observations' => ['prohibited'],
            'notes' => ['prohibited'],
            'unit_id' => ['prohibited'],
            'lot_id' => ['nullable', 'integer'],
            'new_lot_code' => ['nullable', 'string'],
            'lot_code' => ['prohibited'],
            'operation_group_id' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $movement = StockMovement::query()->find($this->integer('stock_movement_id'));

            if ($movement === null) {
                return;
            }

            if ($movement->sign === StockMovementSign::Transfer) {
                $this->assertTransferStores($validator);
            } else {
                $this->assertSingleStore($validator);
            }

            $this->assertLotContract($validator, $movement);
        });
    }

    public function isTransfer(): bool
    {
        $movement = StockMovement::query()->find($this->integer('stock_movement_id'));

        return $movement?->sign === StockMovementSign::Transfer;
    }

    /** @return array<string, mixed> */
    public function movementPayload(): array
    {
        $validated = $this->validated();

        if ($this->isTransfer()) {
            return [
                'product_id' => $validated['product_id'],
                'stock_movement_id' => $validated['stock_movement_id'],
                'qty' => $validated['qty'],
                'origin_store_id' => $validated['origin_store_id'],
                'destination_store_id' => $validated['destination_store_id'],
                'origin_store_bin_id' => $validated['origin_store_bin_id'] ?? null,
                'destination_store_bin_id' => $validated['destination_store_bin_id'] ?? null,
                'lot_id' => $validated['lot_id'] ?? null,
                'new_lot_code' => $validated['new_lot_code'] ?? null,
            ];
        }

        return [
            'product_id' => $validated['product_id'],
            'stock_movement_id' => $validated['stock_movement_id'],
            'qty' => $validated['qty'],
            'store_id' => $validated['store_id'],
            'store_bin_id' => $validated['store_bin_id'] ?? null,
            'lot_id' => $validated['lot_id'] ?? null,
            'new_lot_code' => $validated['new_lot_code'] ?? null,
        ];
    }

    private function assertLotContract(Validator $validator, StockMovement $movement): void
    {
        $product = Product::query()->find($this->integer('product_id'));

        if ($product === null) {
            return;
        }

        $lotId = $this->filled('lot_id') ? $this->integer('lot_id') : null;
        $newCode = $this->filled('new_lot_code') ? LotCode::normalize($this->input('new_lot_code')) : null;
        $inbound = $movement->sign->increasesBalance();

        if (! $product->batch_management) {
            if ($lotId !== null) {
                $validator->errors()->add('lot_id', __('kardex_lote_no_permitido'));
            }

            if ($newCode !== null) {
                $validator->errors()->add('new_lot_code', __('kardex_lote_no_permitido'));
            }

            return;
        }

        if ($inbound) {
            if (($lotId === null) === ($newCode === null)) {
                $validator->errors()->add('lot_id', __('kardex_lote_requerido'));

                return;
            }
        } elseif ($newCode !== null) {
            $validator->errors()->add('new_lot_code', __('kardex_lote_no_permitido'));

            return;
        }

        if ($lotId !== null) {
            $lot = Lot::query()
                ->whereKey($lotId)
                ->where('product_id', $product->id)
                ->first();

            if ($lot === null) {
                $validator->errors()->add('lot_id', __('kardex_lote_no_encontrado'));
            }
        }

        if ($newCode !== null) {
            if (LotCode::isReserved($newCode) || ! LotCode::isValidFormat($newCode)) {
                $validator->errors()->add(
                    'new_lot_code',
                    LotCode::isReserved($newCode) ? __('kardex_lote_codigo_reservado') : __('kardex_lote_codigo_invalido'),
                );

                return;
            }

            $live = Lot::query()
                ->where('product_id', $product->id)
                ->whereRaw('LOWER(code) = ?', [mb_strtolower($newCode)])
                ->exists();

            if ($live) {
                $validator->errors()->add('new_lot_code', __('kardex_lote_duplicado'));
            }
        }
    }

    private function assertSingleStore(Validator $validator): void
    {
        if (! $this->filled('store_id')) {
            $validator->errors()->add('store_id', __('validation.required', ['attribute' => 'store_id']));

            return;
        }

        $store = Store::query()->find($this->integer('store_id'));

        if ($store === null) {
            return;
        }

        $this->assertBinForStore(
            $validator,
            $store,
            $this->input('store_bin_id'),
            'store_bin_id',
        );
    }

    private function assertTransferStores(Validator $validator): void
    {
        if (! $this->filled('origin_store_id')) {
            $validator->errors()->add('origin_store_id', __('validation.required', ['attribute' => 'origin_store_id']));
        }

        if (! $this->filled('destination_store_id')) {
            $validator->errors()->add('destination_store_id', __('validation.required', ['attribute' => 'destination_store_id']));
        }

        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        if ($this->integer('origin_store_id') === $this->integer('destination_store_id')) {
            $validator->errors()->add('destination_store_id', __('kardex_traspaso_mismo_almacen'));

            return;
        }

        $origin = Store::query()->find($this->integer('origin_store_id'));
        $destination = Store::query()->find($this->integer('destination_store_id'));

        if ($origin !== null) {
            $this->assertBinForStore(
                $validator,
                $origin,
                $this->input('origin_store_bin_id'),
                'origin_store_bin_id',
            );
        }

        if ($destination !== null) {
            $this->assertBinForStore(
                $validator,
                $destination,
                $this->input('destination_store_bin_id'),
                'destination_store_bin_id',
            );
        }
    }

    private function assertBinForStore(Validator $validator, Store $store, mixed $binId, string $field): void
    {
        if (! $store->has_map) {
            if ($binId !== null && $binId !== '') {
                $validator->errors()->add($field, __('kardex_hueco_no_permitido'));
            }

            return;
        }

        if ($binId === null || $binId === '') {
            $validator->errors()->add($field, __('kardex_hueco_requerido'));

            return;
        }

        $bin = StoreBin::query()->find($binId);

        if ($bin === null || (int) $bin->store_id !== (int) $store->id) {
            $validator->errors()->add($field, __('kardex_hueco_no_de_este_almacen'));
        }
    }
}
