<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\WorksiteStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Worksite;
use App\Support\Strings\UniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CreateWorksite
{
    /**
     * @param  array{name: string, billing_center?: bool, status?: string|WorksiteStatus}  $data
     * @param  Company|null  $company  Tenant explícito (tab CP / tutelada); null = CurrentCompany.
     */
    public function handle(array $data, ?Company $company = null): Worksite
    {
        return DB::transaction(function () use ($data, $company): Worksite {
            $scope = fn (): Builder => $company === null
                ? Worksite::query()
                : Worksite::query()->withoutGlobalScope('company')->where('company_id', $company->id);

            $data['slug'] = UniqueSlug::from(
                $data['name'],
                fn (string $slug): bool => $scope()->withTrashed()->where('slug', $slug)->exists(),
            );
            $data['billing_center'] = (bool) ($data['billing_center'] ?? false);
            $data['status'] ??= WorksiteStatus::Active->value;

            if ($company !== null) {
                $data['company_id'] = $company->id;
            }

            return Worksite::query()->create($data);
        });
    }
}
