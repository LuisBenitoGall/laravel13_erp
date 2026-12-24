<?php

namespace Database\Factories;

use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreZone;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<StoreZone> */
class StoreZoneFactory extends Factory
{
    protected $model = StoreZone::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'store_id' => Store::factory()->hasMap(),
            'code' => strtoupper(fake()->unique()->bothify('??##')),
            'name' => fake()->words(2, true),
            'template' => [
                'separator' => '-',
                'segments' => ['aisle', 'rack', 'level', 'slot'],
            ],
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (StoreZone $zone): void {
            $this->syncTenant($zone);
        });
    }

    /**
     * @param  list<string>  $segments
     */
    public function withSegments(array $segments): static
    {
        return $this->state(fn (): array => [
            'template' => [
                'separator' => '-',
                'segments' => $segments,
            ],
        ]);
    }

    public function campa(): static
    {
        return $this->withSegments(['slot']);
    }

    private function syncTenant(StoreZone $zone): void
    {
        if ($zone->store_id === null) {
            return;
        }

        $store = Store::withoutGlobalScopes()->find($zone->store_id);

        if ($store === null) {
            return;
        }

        $zone->company_id ??= $store->company_id;
    }
}
