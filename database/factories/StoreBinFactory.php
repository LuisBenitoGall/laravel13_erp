<?php

namespace Database\Factories;

use App\Domains\Inventory\Enums\StoreBinStatus;
use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Models\StoreZone;
use App\Domains\Inventory\Support\StoreMapTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<StoreBin> */
class StoreBinFactory extends Factory
{
    protected $model = StoreBin::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'store_zone_id' => StoreZone::factory(),
            'code' => null,
            'status' => StoreBinStatus::Active,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (StoreBin $bin): void {
            $this->syncFromZone($bin);
        });
    }

    private function syncFromZone(StoreBin $bin): void
    {
        if ($bin->store_zone_id === null) {
            return;
        }

        $zone = StoreZone::withoutGlobalScopes()->find($bin->store_zone_id);

        if ($zone === null) {
            return;
        }

        $bin->company_id ??= $zone->company_id;
        $bin->store_id ??= $zone->store_id;

        if ($bin->code === null || $bin->code === '') {
            $bin->code = $this->exampleCode($zone);
        }
    }

    private function exampleCode(StoreZone $zone): string
    {
        $template = StoreMapTemplate::assertValid($zone->template);
        $parts = [StoreMapTemplate::normalizeCode($zone->code)];

        foreach ($template['segments'] as $segment) {
            $parts[] = match ($segment) {
                'aisle' => 'A',
                'rack' => '03',
                'level' => '02',
                default => strtoupper(fake()->unique()->bothify('??')),
            };
        }

        return implode(StoreMapTemplate::SEPARATOR, $parts);
    }
}
