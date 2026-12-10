<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Enums\ProfitMarginStatus;
use App\Domains\Catalog\Models\ProfitMargin;
use App\Support\Strings\UniqueSlug;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Support\Facades\DB;

class CreateProfitMargin
{
    /** @param  array<string, mixed>  $data */
    public function handle(array $data): ProfitMargin
    {
        return DB::transaction(function () use ($data): ProfitMargin {
            $companyId = app(CurrentCompany::class)->id();

            // Unicidad solo entre no borrados; soft-deleted libera el slug.
            $data['slug'] = UniqueSlug::from(
                (string) ($data['name'] ?? ''),
                fn (string $slug): bool => ProfitMargin::query()
                    ->where('company_id', $companyId)
                    ->where('slug', $slug)
                    ->exists(),
            );
            $data['status'] ??= ProfitMarginStatus::Active->value;

            return ProfitMargin::query()->create($data);
        });
    }
}
