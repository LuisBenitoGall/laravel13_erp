<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\WorksiteStatus;
use App\Domains\Admin\Models\Worksite;
use App\Support\Strings\UniqueSlug;
use Illuminate\Support\Facades\DB;

class CreateWorksite
{
    /**
     * @param  array{name: string, billing_center?: bool, status?: string|WorksiteStatus}  $data
     */
    public function handle(array $data): Worksite
    {
        return DB::transaction(function () use ($data): Worksite {
            $data['slug'] = UniqueSlug::from(
                $data['name'],
                fn (string $slug): bool => Worksite::query()->withTrashed()->where('slug', $slug)->exists(),
            );
            $data['billing_center'] = (bool) ($data['billing_center'] ?? false);
            $data['status'] ??= WorksiteStatus::Active->value;

            return Worksite::query()->create($data);
        });
    }
}
