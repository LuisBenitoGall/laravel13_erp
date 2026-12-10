<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Enums\TariffStatus;
use App\Domains\Catalog\Models\Tariff;
use App\Support\Strings\UniqueSlug;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Support\Facades\DB;

class CreateTariff
{
    /** @param  array<string, mixed>  $data */
    public function handle(array $data): Tariff
    {
        return DB::transaction(function () use ($data): Tariff {
            $companyId = app(CurrentCompany::class)->id();

            // Unicidad solo entre no borrados; soft-deleted libera el slug.
            $data['slug'] = UniqueSlug::from(
                (string) ($data['name'] ?? ''),
                fn (string $slug): bool => Tariff::query()
                    ->where('company_id', $companyId)
                    ->where('slug', $slug)
                    ->exists(),
            );
            $data['status'] ??= TariffStatus::Active->value;

            return Tariff::query()->create($data);
        });
    }
}
