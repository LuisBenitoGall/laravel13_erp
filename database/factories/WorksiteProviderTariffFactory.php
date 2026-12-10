<?php

namespace Database\Factories;

use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteProviderTariff;
use App\Domains\Catalog\Models\Tariff;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorksiteProviderTariff> */
class WorksiteProviderTariffFactory extends Factory
{
    protected $model = WorksiteProviderTariff::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'worksite_id' => Worksite::factory(),
            'provider_id' => Company::factory(),
            'tariff_id' => Tariff::factory(),
            'is_default' => false,
        ];
    }

    public function default(): static
    {
        return $this->state(fn (): array => [
            'is_default' => true,
        ]);
    }
}
