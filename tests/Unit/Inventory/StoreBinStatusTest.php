<?php

use App\Domains\Inventory\Enums\StoreBinStatus;

it('permite transiciones Active ↔ Inactive y identity', function () {
    expect(StoreBinStatus::Active->canTransitionTo(StoreBinStatus::Inactive))->toBeTrue()
        ->and(StoreBinStatus::Inactive->canTransitionTo(StoreBinStatus::Active))->toBeTrue()
        ->and(StoreBinStatus::Active->canTransitionTo(StoreBinStatus::Active))->toBeTrue()
        ->and(StoreBinStatus::Inactive->canTransitionTo(StoreBinStatus::Inactive))->toBeTrue();
});
