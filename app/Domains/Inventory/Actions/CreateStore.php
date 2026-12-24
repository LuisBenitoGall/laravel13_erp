<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Inventory\Enums\StoreStatus;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Support\StorePayload;
use App\Support\Strings\UniqueSlug;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class CreateStore
{
    /** @param  array<string, mixed>  $data */
    public function handle(array $data): Store
    {
        return DB::transaction(function () use ($data): Store {
            $companyId = app(CurrentCompany::class)->id();
            $data = StorePayload::normalize($data);

            unset($data['slug'], $data['featured'], $data['usable_volume_manual'], $data['usable_volume_choice'], $data['has_map']);

            Store::query()
                ->where('company_id', $companyId)
                ->lockForUpdate()
                ->get(['id']);

            $data['status'] = StoreStatus::Active->value;
            $data['featured'] = false;
            $data['has_map'] = false;
            $data = StorePayload::applyUsableOnCreate($data);

            $attempts = 0;

            while (true) {
                $data['slug'] = UniqueSlug::from(
                    (string) ($data['name'] ?? ''),
                    fn (string $slug): bool => Store::query()
                        ->where('company_id', $companyId)
                        ->where('slug', $slug)
                        ->exists(),
                );

                try {
                    return Store::query()->create($data);
                } catch (UniqueConstraintViolationException $exception) {
                    $attempts++;

                    if ($attempts >= 3) {
                        throw $exception;
                    }
                }
            }
        });
    }
}
