<?php

namespace App\Domains\Admin\Support;

use App\Domains\Admin\Models\CustomerProductPrice;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Catalog\Models\Product;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Validation\ValidationException;

/**
 * Integridad de alcance para pactados (obra y producto del provider, unicidad).
 */
final class AssertCustomerProductPriceScope
{
    public static function customerProviderIsCurrentTenant(CustomerProvider $customerProvider): void
    {
        $companyId = app(CurrentCompany::class)->id();

        if ($companyId !== null && (int) $customerProvider->provider_id !== $companyId) {
            throw ValidationException::withMessages([
                'customer_provider_id' => __('precio_pactado_tenant_ajeno'),
            ]);
        }
    }

    public static function worksiteBelongsToProvider(
        CustomerProvider $customerProvider,
        ?int $worksiteId,
    ): void {
        if ($worksiteId === null) {
            return;
        }

        // Solo quita el scope de tenant; SoftDeletes sigue activo (obra borrada ≠ válida).
        $belongs = Worksite::query()
            ->withoutGlobalScope('company')
            ->whereKey($worksiteId)
            ->where('company_id', $customerProvider->provider_id)
            ->exists();

        if (! $belongs) {
            throw ValidationException::withMessages([
                'worksite_id' => __('precio_pactado_centro_coste_ajeno'),
            ]);
        }
    }

    public static function productBelongsToProvider(
        CustomerProvider $customerProvider,
        Product $product,
    ): void {
        if ((int) $product->company_id !== (int) $customerProvider->provider_id) {
            throw ValidationException::withMessages([
                'product_id' => __('precio_pactado_producto_ajeno'),
            ]);
        }
    }

    public static function scopeIsUnique(
        CustomerProvider $customerProvider,
        int $productId,
        ?int $worksiteId,
        ?int $ignoreId = null,
    ): void {
        // Solo quita el scope de tenant; SoftDeletes sigue activo (trashed no bloquea recreate).
        $query = CustomerProductPrice::query()
            ->withoutGlobalScope('current_provider')
            ->where('customer_provider_id', $customerProvider->id)
            ->where('product_id', $productId);

        if ($worksiteId === null) {
            $query->whereNull('worksite_id');
        } else {
            $query->where('worksite_id', $worksiteId);
        }

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'product_id' => __('precio_pactado_duplicado'),
            ]);
        }
    }

    public static function normalizePrice(mixed $raw): string
    {
        if ($raw === null || $raw === '') {
            throw ValidationException::withMessages([
                'price' => __('precio_pactado_importe_obligatorio'),
            ]);
        }

        $asString = is_string($raw) ? trim($raw) : (string) $raw;
        $asString = str_replace(',', '.', $asString);

        if (! is_numeric($asString) || bccomp($asString, '0', 3) < 0) {
            throw ValidationException::withMessages([
                'price' => __('precio_pactado_importe_invalido'),
            ]);
        }

        return bcadd($asString, '0', 3);
    }
}
