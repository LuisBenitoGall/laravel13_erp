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

class ExpandStoreBins
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{created: int, skipped: int, samples: list<string>}
     */
    public function preview(StoreZone $zone, array $data): array
    {
        return DB::transaction(function () use ($zone, $data): array {
            [$store, $codes] = $this->expandLocked($zone, $data);

            return $this->partition($store, $codes);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{created: int, skipped: int}
     */
    public function handle(StoreZone $zone, array $data): array
    {
        return DB::transaction(function () use ($zone, $data): array {
            [$store, $codes] = $this->expandLocked($zone, $data);
            $lockedZone = StoreMapAccess::sessionZone($zone);
            $partition = $this->partition($store, $codes);

            if ($partition['created'] === 0) {
                throw ValidationException::withMessages([
                    'ranges' => __('hueco_ampliar_cero_nuevos'),
                ]);
            }

            $existing = $this->existingCodes($store, $codes);
            $toCreate = array_values(array_diff($codes, $existing));

            if ($toCreate === []) {
                throw ValidationException::withMessages([
                    'ranges' => __('hueco_ampliar_cero_nuevos'),
                ]);
            }

            try {
                foreach ($toCreate as $code) {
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

            return [
                'created' => count($toCreate),
                'skipped' => count($existing),
            ];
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
     * @return array{created: int, skipped: int, samples: list<string>}
     */
    private function partition(Store $store, array $codes): array
    {
        $existing = $this->existingCodes($store, $codes);
        $toCreate = array_values(array_diff($codes, $existing));

        return [
            'created' => count($toCreate),
            'skipped' => count($existing),
            'samples' => array_slice($toCreate, 0, StoreBinRangeExpander::SAMPLE_LIMIT),
        ];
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
