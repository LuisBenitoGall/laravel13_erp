<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\WorksiteStatus;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Support\NormalizeWorksitePricing;
use Illuminate\Support\Facades\DB;

class UpdateWorksite
{
    /**
     * @param  array{
     *     name: string,
     *     status: string|WorksiteStatus,
     *     discount_rates?: list<float|int|string>|null,
     *     margin_rate?: string|float|int|null
     * }  $data
     */
    public function handle(Worksite $worksite, array $data): Worksite
    {
        return DB::transaction(function () use ($worksite, $data): Worksite {
            $worksite->loadMissing('customerProvider');
            $customerProvider = $worksite->customerProvider;
            $status = $data['status'] instanceof WorksiteStatus
                ? $data['status']
                : WorksiteStatus::from((string) $data['status']);

            $worksite->forceFill([
                'name' => $data['name'],
                'status' => $status,
                ...NormalizeWorksitePricing::fields($customerProvider->pricing_mode, $data),
            ])->save();

            return $worksite->refresh();
        });
    }
}
