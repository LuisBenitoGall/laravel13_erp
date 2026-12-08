<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\Worksite;
use App\Support\Strings\UniqueSlug;
use Illuminate\Support\Facades\DB;

class UpdateWorksite
{
    /** @param  array<string, mixed>  $data */
    public function handle(Worksite $worksite, array $data): Worksite
    {
        return DB::transaction(function () use ($worksite, $data): Worksite {
            unset($data['slug']);

            if (array_key_exists('name', $data) && (string) $data['name'] !== $worksite->name) {
                $data['slug'] = UniqueSlug::from(
                    (string) $data['name'],
                    fn (string $slug): bool => Worksite::query()
                        ->withoutGlobalScope('company')
                        ->where('company_id', $worksite->company_id)
                        ->withTrashed()
                        ->where('slug', $slug)
                        ->whereKeyNot($worksite->id)
                        ->exists(),
                );
            }

            $worksite->update($data);

            return $worksite->refresh();
        });
    }
}
