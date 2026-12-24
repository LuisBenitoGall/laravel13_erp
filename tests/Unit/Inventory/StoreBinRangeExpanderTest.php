<?php

use App\Domains\Inventory\Support\StoreBinRangeExpander;
use Illuminate\Validation\ValidationException;

/**
 * @return array{separator: string, segments: list<string>}
 */
function expanderPickingTemplate(): array
{
    return [
        'separator' => '-',
        'segments' => ['aisle', 'rack', 'level', 'slot'],
    ];
}

/**
 * @return array<string, array{from: string, to: string}>
 */
function expanderPickingRanges(): array
{
    return [
        'aisle' => ['from' => 'A', 'to' => 'C'],
        'rack' => ['from' => '01', 'to' => '08'],
        'level' => ['from' => '1', 'to' => '4'],
        'slot' => ['from' => 'A', 'to' => 'B'],
    ];
}

it('expande el rango picking e incluye los extremos compuestos', function () {
    $codes = StoreBinRangeExpander::expandCodes('PCK', expanderPickingTemplate(), expanderPickingRanges());

    expect($codes)->toHaveCount(192)
        ->and($codes)->toContain('PCK-A-01-1-A')
        ->and($codes)->toContain('PCK-C-08-4-B')
        ->and($codes[0])->toBe('PCK-A-01-1-A')
        ->and($codes[1])->toBe('PCK-A-01-1-B');
});

it('conserva el ancho numérico y rechaza anchos distintos', function () {
    expect(StoreBinRangeExpander::expandRange('01', '03', 'rack'))->toBe(['01', '02', '03']);

    expect(fn () => StoreBinRangeExpander::expandRange('1', '08', 'rack'))
        ->toThrow(ValidationException::class);
});

it('rechaza formas que no son letra suelta ni número', function () {
    expect(fn () => StoreBinRangeExpander::expandRange('AA', 'AC', 'aisle'))
        ->toThrow(ValidationException::class);

    expect(fn () => StoreBinRangeExpander::expandRange('A1', 'A8', 'aisle'))
        ->toThrow(ValidationException::class);
});

it('rechaza un desde posterior a hasta', function () {
    expect(fn () => StoreBinRangeExpander::expandRange('C', 'A', 'aisle'))
        ->toThrow(ValidationException::class);

    expect(fn () => StoreBinRangeExpander::expandRange('08', '01', 'rack'))
        ->toThrow(ValidationException::class);
});

it('rechaza una tanda que supera 2000 huecos', function () {
    expect(fn () => StoreBinRangeExpander::expandCodes('CMP', [
        'separator' => '-',
        'segments' => ['slot'],
    ], [
        'slot' => ['from' => '0001', 'to' => '2001'],
    ]))->toThrow(ValidationException::class);
});

it('admite una tanda de exactamente 2000 huecos', function () {
    $codes = StoreBinRangeExpander::expandCodes('CMP', [
        'separator' => '-',
        'segments' => ['slot'],
    ], [
        'slot' => ['from' => '0001', 'to' => '2000'],
    ]);

    expect($codes)->toHaveCount(2000)
        ->and($codes[0])->toBe('CMP-0001')
        ->and($codes[1999])->toBe('CMP-2000');
});
