<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\WorksiteStatus;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Support\NormalizeWorksitePricing;
use Illuminate\Support\Facades\DB;

class CreateWorksite
{
    /**
     * @param  array{
     *     name: string,
     *     status?: string|WorksiteStatus,
     *     discount_rates?: list<float|int|string>|null,
     *     margin_rate?: string|float|int|null
     * }  $data
     */
    public function handle(CustomerProvider $customerProvider, array $data): Worksite
    {
        return DB::transaction(function () use ($customerProvider, $data): Worksite {
            $status = $data['status'] ?? WorksiteStatus::Active;
            if (is_string($status)) {
                $status = WorksiteStatus::from($status);
            }

            return Worksite::query()->create([
                'customer_provider_id' => $customerProvider->id,
                'provider_id' => $customerProvider->provider_id,
                'name' => $data['name'],
                'status' => $status,
                ...NormalizeWorksitePricing::fields($customerProvider->pricing_mode, $data),
            ]);
        });
    }
}
