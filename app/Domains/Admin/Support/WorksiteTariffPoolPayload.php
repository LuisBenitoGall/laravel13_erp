<?php

namespace App\Domains\Admin\Support;

use App\Domains\Admin\Http\Resources\WorksiteProviderTariffResource;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteProviderTariff;
use App\Domains\Catalog\Enums\TariffStatus;
use App\Domains\Catalog\Models\Tariff;
use App\Support\Tenancy\CurrentCompany;

final class WorksiteTariffPoolPayload
{
    /**
     * @return array{
     *     assigned_tariffs: list<array<string, mixed>>,
     *     tariff_options: list<array{value: string, label: string}>
     * }
     */
    public static function for(Worksite $worksite): array
    {
        $providerId = app(CurrentCompany::class)->id();

        $assigned = WorksiteProviderTariff::query()
            ->where('worksite_id', $worksite->id)
            ->where('provider_id', $providerId)
            ->with('tariff:id,name,discount_rate,status')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        $assignedTariffIds = $assigned->pluck('tariff_id')->all();

        $options = Tariff::query()
            ->where('company_id', $providerId)
            ->where('status', TariffStatus::Active)
            ->when($assignedTariffIds !== [], fn ($q) => $q->whereKeyNot($assignedTariffIds))
            ->orderBy('name')
            ->get(['id', 'name', 'discount_rate'])
            ->map(fn (Tariff $tariff): array => [
                'value' => (string) $tariff->id,
                'label' => $tariff->name.' ('.(string) $tariff->discount_rate.' %)',
            ])
            ->values()
            ->all();

        return [
            'assigned_tariffs' => WorksiteProviderTariffResource::collection($assigned)->resolve(),
            'tariff_options' => $options,
        ];
    }
}
