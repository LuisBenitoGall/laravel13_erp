<?php

use App\Domains\Admin\Actions\SetDefaultUnit;
use App\Domains\Admin\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('marca una Unit como default y desmarca las demás', function () {
    $first = Unit::query()->where('is_default', true)->first()
        ?? Unit::factory()->create(['is_default' => true]);
    $second = Unit::factory()->create(['is_default' => false]);

    app(SetDefaultUnit::class)->handle($second);

    expect($first->fresh()->is_default)->toBeFalse()
        ->and($second->fresh()->is_default)->toBeTrue()
        ->and(Unit::query()->where('is_default', true)->count())->toBe(1);
});
