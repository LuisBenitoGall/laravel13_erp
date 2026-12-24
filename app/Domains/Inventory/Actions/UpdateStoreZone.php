<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Models\StoreZone;
use App\Domains\Inventory\Support\StoreMapAccess;
use App\Domains\Inventory\Support\StoreMapTemplate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class UpdateStoreZone
{
    /** @param  array<string, mixed>  $data */
    public function handle(Store $store, StoreZone $zone, array $data): StoreZone
    {
        return DB::transaction(function () use ($store, $zone, $data): StoreZone {
            $store = StoreMapAccess::sessionStore($store);
            $zone = StoreMapAccess::sessionZone($zone);
            StoreMapAccess::assertHasMap($store);

            if ((int) $zone->store_id !== (int) $store->id) {
                throw ValidationException::withMessages([
                    'store_zone_id' => __('zona_ajena_almacen'),
                ]);
            }

            Store::query()
                ->whereKey($store->id)
                ->lockForUpdate()
                ->first();

            $zone = StoreZone::query()->whereKey($zone->id)->lockForUpdate()->firstOrFail();

            $validated = Validator::make($data, [
                'code' => ['required', 'string'],
                'name' => ['required', 'string', 'max:255'],
                'template' => ['required', 'array'],
            ])->validate();

            $code = StoreMapTemplate::normalizeCode((string) $validated['code']);
            StoreMapTemplate::assertZoneCode($code);
            $template = StoreMapTemplate::assertValid($validated['template']);
            $currentTemplate = StoreMapTemplate::assertValid($zone->template);
            $oldCode = StoreMapTemplate::normalizeCode($zone->code);

            $duplicate = StoreZone::withTrashed()
                ->where('store_id', $store->id)
                ->where('code', $code)
                ->whereKeyNot($zone->id)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'code' => __('zona_codigo_duplicado'),
                ]);
            }

            $hasBins = $zone->bins()->withTrashed()->exists();
            $templateChanged = $currentTemplate !== $template;

            if ($templateChanged && $hasBins) {
                throw ValidationException::withMessages([
                    'segments' => __('zona_plantilla_bloqueada'),
                ]);
            }

            $rewrites = [];

            if ($code !== $oldCode) {
                $rewrites = $this->plannedBinRewrites($zone, $code);
                $this->assertNoBinCollisions($store, $rewrites);
            }

            try {
                $zone->update([
                    'code' => $code,
                    'name' => $validated['name'],
                    'template' => $template,
                ]);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'code' => __('zona_codigo_duplicado'),
                ]);
            }

            foreach ($rewrites as $binId => $newBinCode) {
                StoreBin::withTrashed()
                    ->whereKey($binId)
                    ->update(['code' => $newBinCode]);
            }

            return $zone->refresh();
        });
    }

    /**
     * @return array<int, string>
     */
    private function plannedBinRewrites(StoreZone $zone, string $newCode): array
    {
        $rewrites = [];

        $bins = StoreBin::withTrashed()
            ->where('store_zone_id', $zone->id)
            ->orderBy('id')
            ->get(['id', 'code']);

        foreach ($bins as $bin) {
            $parts = explode(StoreMapTemplate::SEPARATOR, (string) $bin->code);
            $parts[0] = $newCode;

            $rewrites[(int) $bin->id] = implode(StoreMapTemplate::SEPARATOR, $parts);
        }

        return $rewrites;
    }

    /**
     * @param  array<int, string>  $rewrites
     */
    private function assertNoBinCollisions(Store $store, array $rewrites): void
    {
        if ($rewrites === []) {
            return;
        }

        $newCodes = array_values($rewrites);
        $ownIds = array_keys($rewrites);

        $collision = StoreBin::withTrashed()
            ->where('store_id', $store->id)
            ->whereIn('code', $newCodes)
            ->whereNotIn('id', $ownIds)
            ->exists();

        if ($collision) {
            throw ValidationException::withMessages([
                'code' => __('hueco_codigo_duplicado'),
            ]);
        }
    }
}
