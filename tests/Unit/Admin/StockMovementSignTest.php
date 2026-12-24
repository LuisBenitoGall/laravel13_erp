<?php

use App\Domains\Admin\Enums\StockMovementSign;

it('los signos de movimiento son s r x y', function () {
    expect(array_map(fn (StockMovementSign $sign) => $sign->value, StockMovementSign::cases()))
        ->toBe(['s', 'r', 'x', 'y']);
});

it('s e y suman y r resta', function () {
    expect(StockMovementSign::Sum->increasesBalance())->toBeTrue()
        ->and(StockMovementSign::InternalReturn->increasesBalance())->toBeTrue()
        ->and(StockMovementSign::Subtract->decreasesBalance())->toBeTrue()
        ->and(StockMovementSign::Transfer->increasesBalance())->toBeFalse()
        ->and(StockMovementSign::Transfer->decreasesBalance())->toBeFalse();
});
