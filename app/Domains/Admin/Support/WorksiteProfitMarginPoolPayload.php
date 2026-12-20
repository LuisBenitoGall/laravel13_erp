<?php

namespace App\Domains\Admin\Support;

use App\Domains\Admin\Http\Resources\WorksiteProviderProfitMarginResource;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteProviderProfitMargin;
use App\Domains\Catalog\Enums\ProfitMarginStatus;
use App\Domains\Catalog\Models\ProfitMargin;
use App\Support\Tenancy\CurrentCompany;

final class WorksiteProfitMarginPoolPayload
{
    /**
     * @return array{
     *     assigned_profit_margins: list<array<string, mixed>>,
     *     profit_margin_options: list<array{value: string, label: string}>
     * }
     */
    public static function for(Worksite $worksite): array
    {
        $providerId = app(CurrentCompany::class)->id();

        $assigned = WorksiteProviderProfitMargin::query()
            ->where('worksite_id', $worksite->id)
            ->where('provider_id', $providerId)
            ->with('profitMargin:id,name,margin_rate,status')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        $assignedIds = $assigned->pluck('profit_margin_id')->all();

        $options = ProfitMargin::query()
            ->where('company_id', $providerId)
            ->where('status', ProfitMarginStatus::Active)
            ->when($assignedIds !== [], fn ($q) => $q->whereKeyNot($assignedIds))
            ->orderBy('name')
            ->get(['id', 'name', 'margin_rate'])
            ->map(fn (ProfitMargin $margin): array => [
                'value' => (string) $margin->id,
                'label' => $margin->name.' ('.(string) $margin->margin_rate.' %)',
            ])
            ->values()
            ->all();

        return [
            'assigned_profit_margins' => WorksiteProviderProfitMarginResource::collection($assigned)->resolve(),
            'profit_margin_options' => $options,
        ];
    }
}
