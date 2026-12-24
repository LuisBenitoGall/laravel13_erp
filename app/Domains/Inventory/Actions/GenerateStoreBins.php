<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Inventory\Enums\StoreBinStatus;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Models\StoreZone;
use App\Domains\Inventory\Support\StoreBinRangeExpander;
use App\Domains\Inventory\Support\StoreMapAccess;
use App\Domains\Inventory\Support\StoreMapTemplate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class GenerateStoreBins
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{count: int, samples: list<string>, collisions: list<string>}
     */
    public function preview(StoreZone $zone, array $data): array
    {
        return DB::transaction(function () use ($zone, $data): array {
            [$store, $codes] = $this->expandLocked($zone, $data);
            $collisions = $this->existingCodes($store, $codes);

            return [
                'count' => count($codes),
                'samples' => array_slice($codes, 0, StoreBinRangeExpander::SAMPLE_LIMIT),
                'collisions' => $collisions,
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(StoreZone $zone, array $data): int
    {
        return DB::transaction(function () use ($zone, $data): int {
            [$store, $codes] = $this->expandLocked($zone, $data);
            $lockedZone = StoreMapAccess::sessionZone($zone);

            if ($this->existingCodes($store, $codes) !== []) {
                throw ValidationException::withMessages([
                    'ranges' => __('hueco_tanda_choque'),
                ]);
            }

            try {
                foreach ($codes as $code) {
                    $bin = new StoreBin([
                        'store_id' => $store->id,
                        'store_zone_id' => $lockedZone->id,
                        'code' => $code,
                        'status' => StoreBinStatus::Active,
                    ]);
                    $bin->company_id = $store->company_id;
                    $bin->save();
                }
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'ranges' => __('hueco_tanda_choque'),
                ]);
            }

            return count($codes);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: Store, 1: list<string>}
     */
    private function expandLocked(StoreZone $zone, array $data): array
    {
        $zone = StoreMapAccess::sessionZone($zone);
        $store = StoreMapAccess::sessionStore($zone->store()->firstOrFail());
        StoreMapAccess::assertHasMap($store);

        Store::query()
            ->whereKey($store->id)
            ->lockForUpdate()
            ->first();

        $validated = Validator::make($data, [
            'ranges' => ['required', 'array'],
        ])->validate();

        $template = StoreMapTemplate::assertValid($zone->template);
        $codes = StoreBinRangeExpander::expandCodes(
            StoreMapTemplate::normalizeCode($zone->code),
            $template,
            $validated['ranges'],
        );

        return [$store, $codes];
    }

    /**
     * @param  list<string>  $codes
     * @return list<string>
     */
    private function existingCodes(Store $store, array $codes): array
    {
        if ($codes === []) {
            return [];
        }

        return StoreBin::withTrashed()
            ->where('store_id', $store->id)
            ->whereIn('code', $codes)
            ->orderBy('code')
            ->pluck('code')
            ->all();
    }
}
