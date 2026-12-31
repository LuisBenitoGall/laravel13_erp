<?php

use App\Domains\Admin\Actions\DisableModuleForCompany;
use App\Domains\Admin\Actions\SetDefaultUnit;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\StockMovement;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Actions\CreateLot;
use App\Domains\Inventory\Actions\RecordStock;
use App\Domains\Inventory\Actions\TransferStock;
use App\Domains\Inventory\Models\Lot;
use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Models\StockTotal;
use App\Domains\Inventory\Models\Store;
use Database\Seeders\AdminCatalogSeeder;
use Database\Seeders\StockMovementsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/InventoryTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

function lotMoveSetup(bool $batch = true): array
{
    test()->seed(AdminCatalogSeeder::class);
    test()->seed(StockMovementsSeeder::class);

    $company = Company::factory()->create();
    $unit = Unit::factory()->create();
    app(SetDefaultUnit::class)->handle($unit);

    $product = Product::factory()->physical()->create([
        'company_id' => $company->id,
        'stock_management' => true,
        'batch_management' => $batch,
        'name' => 'Pieza lote puesto',
    ]);
    $store = Store::factory()->create([
        'company_id' => $company->id,
        'name' => 'Nave puesto',
    ]);
    $em = StockMovement::query()->where('acronym', 'EM')->firstOrFail();
    $sm = StockMovement::query()->where('acronym', 'SM')->firstOrFail();
    $ta = StockMovement::query()->where('acronym', 'TA')->firstOrFail();
    $di = StockMovement::query()->where('acronym', 'DI')->firstOrFail();

    actingInventoryUser($company, [...inventoryPermissions(), 'lots.create']);

    return compact('company', 'unit', 'product', 'store', 'em', 'sm', 'ta', 'di');
}

it('puesto lista lotes con inventory.create aunque falte lots.view', function () {
    $ctx = lotMoveSetup();
    Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $ctx['product']->id, 'code' => 'b']);
    Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $ctx['product']->id, 'code' => 'A']);
    Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $ctx['product']->id, 'code' => 'C'])->delete();
    actingInventoryUser($ctx['company'], ['stocks.access', 'inventory.create']);

    $payload = $this->getJson(route('stocks.inventory.products.lots', $ctx['product']))
        ->assertOk()
        ->json();

    expect($payload['data'])->toBe([
        ['id' => Lot::query()->where('code', 'A')->value('id'), 'code' => 'A'],
        ['id' => Lot::query()->where('code', 'b')->value('id'), 'code' => 'b'],
    ]);
});

it('puesto 404 si producto ajeno o sin flag', function () {
    $ctx = lotMoveSetup();
    $plain = Product::factory()->physical()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => true,
        'batch_management' => false,
    ]);
    $noStock = Product::factory()->physical()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => false,
        'batch_management' => true,
    ]);
    $trashed = Product::factory()->physical()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => true,
        'batch_management' => true,
    ]);
    $trashed->delete();
    $other = Company::factory()->create();
    $foreign = Product::factory()->physical()->create([
        'company_id' => $other->id,
        'stock_management' => true,
        'batch_management' => true,
    ]);

    $this->getJson(route('stocks.inventory.products.lots', $plain))->assertNotFound();
    $this->getJson(route('stocks.inventory.products.lots', $noStock))->assertNotFound();
    $this->getJson(route('stocks.inventory.products.lots', $trashed))->assertNotFound();
    $this->getJson(route('stocks.inventory.products.lots', $foreign))->assertNotFound();
});

it('puesto lotes responde 403 sin inventory.create', function () {
    $ctx = lotMoveSetup();
    actingInventoryUser($ctx['company'], ['stocks.access', 'inventory.view']);

    $this->getJson(route('stocks.inventory.products.lots', $ctx['product']))->assertForbidden();
});

it('V-21 bloquea el listado de lotes del puesto si stocks está apagado', function () {
    $ctx = lotMoveSetup();
    app(DisableModuleForCompany::class)->handle($ctx['company'], Module::query()->where('slug', 'stocks')->firstOrFail());

    $this->getJson(route('stocks.inventory.products.lots', $ctx['product']))->assertForbidden();
});

it('props Movements incluyen batch_management, lot_id y can.create_lot', function () {
    $ctx = lotMoveSetup();
    $lot = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'SEL',
    ]);

    $this->get(route('stocks.inventory.movements', [
        'product' => $ctx['product']->id,
        'lot' => $lot->id,
    ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Inventory/Movements')
            ->where('product.batch_management', true)
            ->where('context.lot_id', $lot->id)
            ->where('can.create_lot', true));
});

it('flag off prohíbe lot_id y new_lot_code', function () {
    $ctx = lotMoveSetup(false);

    $this->get(route('stocks.inventory.movements', ['product' => $ctx['product']->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('product.batch_management', false));

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
        'lot_id' => 1,
    ])->assertSessionHasErrors('lot_id');

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
        'new_lot_code' => 'L-1',
    ])->assertSessionHasErrors('new_lot_code');
});

it('flag on entrada exige exactamente uno de lot_id o new_lot_code', function () {
    $ctx = lotMoveSetup();
    $lot = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'IN-1',
    ]);

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '2',
    ])->assertSessionHasErrors('lot_id');

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '2',
        'lot_id' => $lot->id,
        'new_lot_code' => 'IN-2',
    ])->assertSessionHasErrors('lot_id');

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '2',
        'lot_id' => $lot->id,
    ])->assertRedirect(route('stocks.inventory.movements', [
        'product' => $ctx['product']->id,
        'store' => $ctx['store']->id,
        'movement' => $ctx['em']->id,
        'lot' => $lot->id,
    ]));

    expect(Stock::query()->where('lot_id', $lot->id)->value('result'))->toBe('2.000')
        ->and(StockTotal::query()->where('store_id', $ctx['store']->id)->value('total'))->toBe('2.000');
});

it('entrada con new_lot_code crea o restaura y DI también exige lote', function () {
    $ctx = lotMoveSetup();

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['di']->id,
        'qty' => '1',
    ])->assertSessionHasErrors(['lot_id' => __('kardex_lote_requerido')]);

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '3',
        'new_lot_code' => 'NEW-1',
    ])->assertRedirect();

    $lot = Lot::query()->where('code', 'NEW-1')->firstOrFail();
    expect(Stock::query()->where('lot_id', $lot->id)->value('qty'))->toBe('3.000');

    $lot->delete();

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['di']->id,
        'qty' => '1',
        'new_lot_code' => 'NEW-1',
    ])->assertRedirect();

    expect(Lot::query()->whereKey($lot->id)->exists())->toBeTrue()
        ->and(Stock::query()->where('lot_id', $lot->id)->count())->toBe(2);

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
        'new_lot_code' => 'NEW-1',
    ])->assertSessionHasErrors('new_lot_code');

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
        'new_lot_code' => '1',
    ])->assertSessionHasErrors('new_lot_code');
});

it('crear lote en puesto sin lots.create responde 403 y elegir lot_id no', function () {
    $ctx = lotMoveSetup();
    $lot = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'OK-1',
    ]);
    actingInventoryUser($ctx['company']);

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
        'new_lot_code' => 'NOPE',
    ])->assertForbidden();

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
        'lot_id' => $lot->id,
    ])->assertRedirect();
});

it('salida con lot_id acota y permite negativo; sin lot_id sigue FIFO', function () {
    $ctx = lotMoveSetup();
    $first = Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $ctx['product']->id, 'code' => 'F-1']);
    $second = Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $ctx['product']->id, 'code' => 'F-2']);

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '6',
        'lot_id' => $first->id,
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '8',
        'lot_id' => $second->id,
    ]);

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '5',
        'new_lot_code' => 'NO',
    ])->assertSessionHasErrors('new_lot_code');

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '5',
        'lot_id' => $first->id,
    ]);

    expect(Stock::query()->where('lot_id', $first->id)->orderByDesc('id')->value('result'))->toBe('1.000')
        ->and(Stock::query()->where('lot_id', $second->id)->orderByDesc('id')->value('result'))->toBe('8.000');

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '3',
        'lot_id' => $first->id,
    ]);

    expect(Stock::query()->where('lot_id', $first->id)->orderByDesc('id')->value('result'))->toBe('-2.000');
});

it('traspaso con lote hereda el mismo lote en destino', function () {
    $ctx = lotMoveSetup();
    $lot = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'TR-1',
    ]);
    $destination = Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Destino lote',
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '4',
        'lot_id' => $lot->id,
    ]);

    app(TransferStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'stock_movement_id' => $ctx['ta']->id,
        'qty' => '4',
        'origin_store_id' => $ctx['store']->id,
        'destination_store_id' => $destination->id,
        'lot_id' => $lot->id,
    ]);

    expect(Stock::query()->where('store_id', $destination->id)->value('lot_id'))->toBe($lot->id)
        ->and(StockTotal::query()->where('store_id', $destination->id)->value('total'))->toBe('4.000');
});

it('FIFO ignora lote trashed y el fallback usa lastCreatedOrStartup', function () {
    $ctx = lotMoveSetup();
    $gone = Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $ctx['product']->id, 'code' => 'OLD']);
    $alive = Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $ctx['product']->id, 'code' => 'NEW']);

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '5',
        'lot_id' => $gone->id,
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '5',
        'lot_id' => $gone->id,
    ]);
    $gone->delete();

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '2',
    ]);

    expect(Stock::query()->where('lot_id', $gone->id)->where('stock_movement_id', $ctx['sm']->id)->count())->toBe(1)
        ->and(Stock::query()->where('lot_id', $alive->id)->orderByDesc('id')->value('result'))->toBe('-2.000');

    $alive->delete();

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '1',
    ]);

    $startup = Lot::query()->where('product_id', $ctx['product']->id)->where('code', Lot::STARTUP_CODE)->firstOrFail();
    expect(Stock::query()->where('lot_id', $startup->id)->orderByDesc('id')->value('result'))->toBe('-1.000');
});

it('borrar lote 1 vacío y entrada flag off restaura el mismo id', function () {
    $ctx = lotMoveSetup();
    $startup = app(CreateLot::class)->handle([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => Lot::STARTUP_CODE,
    ], systemBootstrap: true);
    $startup->delete();

    $ctx['product']->forceFill(['batch_management' => false])->save();

    $line = app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '2',
    ]);

    expect($line->lot_id)->toBe($startup->id)
        ->and(Lot::query()->whereKey($startup->id)->exists())->toBeTrue();
});

it('Actions directas aplican el contrato de lote', function () {
    $ctx = lotMoveSetup();
    $lot = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'DIR-OK',
    ]);
    $trashed = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'DIR-TR',
    ]);
    $trashed->delete();
    $destination = Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Destino action directa',
    ]);

    expect(fn () => app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
    ]))->toThrow(ValidationException::class);

    foreach ([
        ['stock_movement_id' => $ctx['sm']->id, 'qty' => '1', 'new_lot_code' => 'DIR-1'],
        ['stock_movement_id' => $ctx['sm']->id, 'qty' => '1', 'lot_id' => $trashed->id],
        ['stock_movement_id' => $ctx['sm']->id, 'qty' => '1', 'lot_id' => 999999],
    ] as $payload) {
        expect(fn () => app(RecordStock::class)->handle($payload + [
            'product_id' => $ctx['product']->id,
            'store_id' => $ctx['store']->id,
        ]))->toThrow(ValidationException::class);
    }

    foreach ([
        ['lot_id' => $trashed->id],
        ['new_lot_code' => 'DIR-2'],
    ] as $lotPayload) {
        expect(fn () => app(TransferStock::class)->handle($lotPayload + [
            'product_id' => $ctx['product']->id,
            'stock_movement_id' => $ctx['ta']->id,
            'qty' => '1',
            'origin_store_id' => $ctx['store']->id,
            'destination_store_id' => $destination->id,
        ]))->toThrow(ValidationException::class);
    }

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
        'lot_id' => $lot->id,
    ]);

    actingInventoryUser($ctx['company']);

    expect(fn () => app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
        'new_lot_code' => 'DIR-1',
    ]))->toThrow(AuthorizationException::class);
});

it('valida lot_id ajeno, trashed, otro producto o inexistente', function () {
    $ctx = lotMoveSetup();
    $otherProduct = Product::factory()->physical()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => true,
        'batch_management' => true,
    ]);
    $otherLot = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $otherProduct->id,
        'code' => 'OT-1',
    ]);
    $trashed = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'TR-1',
    ]);
    $trashed->delete();
    $otherCompany = Company::factory()->create();
    $foreignProduct = Product::factory()->physical()->create([
        'company_id' => $otherCompany->id,
        'stock_management' => true,
        'batch_management' => true,
    ]);
    $foreignLot = Lot::factory()->create([
        'company_id' => $otherCompany->id,
        'product_id' => $foreignProduct->id,
        'code' => 'FO-1',
    ]);

    foreach ([$otherLot->id, $trashed->id, $foreignLot->id, 999999] as $badLotId) {
        $this->post(route('stocks.inventory.store'), [
            'product_id' => $ctx['product']->id,
            'store_id' => $ctx['store']->id,
            'stock_movement_id' => $ctx['em']->id,
            'qty' => '1',
            'lot_id' => $badLotId,
        ])->assertSessionHasErrors(['lot_id' => __('kardex_lote_no_encontrado')]);
    }

    expect(Stock::query()->count())->toBe(0);
});

it('valida new_lot_code en HTTP: formato, trim, 1, duplicado CI y QueryException', function () {
    $ctx = lotMoveSetup();
    Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'DUP-1',
    ]);
    $base = [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
    ];

    $this->post(route('stocks.inventory.store'), $base + ['new_lot_code' => '   '])
        ->assertSessionHasErrors(['lot_id' => __('kardex_lote_requerido')]);

    foreach (['A B', 'A.B', 'A/B', 'código', str_repeat('A', 51)] as $bad) {
        $this->post(route('stocks.inventory.store'), $base + ['new_lot_code' => $bad])
            ->assertSessionHasErrors('new_lot_code');
    }

    $this->post(route('stocks.inventory.store'), $base + ['new_lot_code' => '1'])
        ->assertSessionHasErrors(['new_lot_code' => __('kardex_lote_codigo_reservado')]);

    $this->post(route('stocks.inventory.store'), $base + ['new_lot_code' => 'dup-1'])
        ->assertSessionHasErrors(['new_lot_code' => __('kardex_lote_duplicado')]);

    expect(Stock::query()->count())->toBe(0);

    $this->post(route('stocks.inventory.store'), $base + ['new_lot_code' => '  New-A_1  '])
        ->assertRedirect();

    $lot = Lot::query()
        ->where('product_id', $ctx['product']->id)
        ->where('code', 'New-A_1')
        ->firstOrFail();

    expect(Stock::query()->where('lot_id', $lot->id)->value('qty'))->toBe('1.000');

    $this->post(route('stocks.inventory.store'), $base + ['new_lot_code' => 'new-a_1'])
        ->assertSessionHasErrors(['new_lot_code' => __('kardex_lote_duplicado')]);

    $active = true;
    $inserted = false;
    $event = 'eloquent.creating: '.Lot::class;

    Event::listen($event, function () use (&$active, &$inserted, $ctx): void {
        if (! $active || $inserted) {
            return;
        }

        $inserted = true;
        $now = now();
        DB::table('lots')->insert([
            'company_id' => $ctx['company']->id,
            'product_id' => $ctx['product']->id,
            'code' => 'RACE-L',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    });

    try {
        $this->post(route('stocks.inventory.store'), $base + ['new_lot_code' => 'RACE-L'])
            ->assertSessionHasErrors(['new_lot_code' => __('kardex_lote_duplicado')]);
    } finally {
        $active = false;
    }

    expect($inserted)->toBeTrue()
        ->and(Stock::query()->count())->toBe(1);
});

it('salida HTTP con lot_id resta solo ese lote y permite negativo', function () {
    $ctx = lotMoveSetup();
    $first = Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $ctx['product']->id, 'code' => 'S-1']);
    $second = Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $ctx['product']->id, 'code' => 'S-2']);

    foreach ([[$first, '6'], [$second, '8']] as [$lot, $qty]) {
        app(RecordStock::class)->handle([
            'product_id' => $ctx['product']->id,
            'store_id' => $ctx['store']->id,
            'stock_movement_id' => $ctx['em']->id,
            'qty' => $qty,
            'lot_id' => $lot->id,
        ]);
    }

    $base = [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '8',
    ];

    $this->post(route('stocks.inventory.store'), $base + ['new_lot_code' => 'NO'])
        ->assertSessionHasErrors('new_lot_code');

    $this->post(route('stocks.inventory.store'), $base + ['lot_code' => 'S-1'])
        ->assertSessionHasErrors('lot_code');

    $this->post(route('stocks.inventory.store'), $base + ['lot_id' => $first->id])
        ->assertRedirect(route('stocks.inventory.movements', [
            'product' => $ctx['product']->id,
            'store' => $ctx['store']->id,
            'movement' => $ctx['sm']->id,
            'lot' => $first->id,
        ]));

    expect(Stock::query()->where('lot_id', $first->id)->orderByDesc('id')->value('result'))->toBe('-2.000')
        ->and(Stock::query()->where('lot_id', $second->id)->orderByDesc('id')->value('result'))->toBe('8.000')
        ->and(StockTotal::query()->where('store_id', $ctx['store']->id)->value('total'))->toBe('6.000');
});

it('traspaso HTTP con lot_id mueve el lote y permite negativo en origen', function () {
    $ctx = lotMoveSetup();
    $lot = Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $ctx['product']->id, 'code' => 'T-1']);
    $other = Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $ctx['product']->id, 'code' => 'T-2']);
    $destination = Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Destino traspaso lote',
    ]);

    foreach ([[$lot, '4'], [$other, '5']] as [$item, $qty]) {
        app(RecordStock::class)->handle([
            'product_id' => $ctx['product']->id,
            'store_id' => $ctx['store']->id,
            'stock_movement_id' => $ctx['em']->id,
            'qty' => $qty,
            'lot_id' => $item->id,
        ]);
    }

    $base = [
        'product_id' => $ctx['product']->id,
        'stock_movement_id' => $ctx['ta']->id,
        'qty' => '6',
        'origin_store_id' => $ctx['store']->id,
        'destination_store_id' => $destination->id,
    ];

    $this->post(route('stocks.inventory.store'), $base + ['new_lot_code' => 'NO'])
        ->assertSessionHasErrors('new_lot_code');

    $this->post(route('stocks.inventory.store'), $base + ['lot_code' => 'T-1'])
        ->assertSessionHasErrors('lot_code');

    $this->post(route('stocks.inventory.store'), $base + ['lot_id' => $lot->id])
        ->assertRedirect(route('stocks.inventory.movements', [
            'product' => $ctx['product']->id,
            'store' => $ctx['store']->id,
            'movement' => $ctx['ta']->id,
            'lot' => $lot->id,
        ]));

    expect(Stock::query()->where('store_id', $ctx['store']->id)->where('lot_id', $lot->id)->orderByDesc('id')->value('result'))->toBe('-2.000')
        ->and(Stock::query()->where('store_id', $ctx['store']->id)->where('lot_id', $other->id)->orderByDesc('id')->value('result'))->toBe('5.000')
        ->and(Stock::query()->where('store_id', $destination->id)->where('lot_id', $lot->id)->value('result'))->toBe('6.000')
        ->and(StockTotal::query()->where('store_id', $ctx['store']->id)->value('total'))->toBe('3.000')
        ->and(StockTotal::query()->where('store_id', $destination->id)->value('total'))->toBe('6.000');
});

it('salida HTTP flag on sin lot_id reparte FIFO', function () {
    $ctx = lotMoveSetup();
    $first = Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $ctx['product']->id, 'code' => 'H-1']);
    $second = Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $ctx['product']->id, 'code' => 'H-2']);

    foreach ([[$first, '6'], [$second, '8']] as [$lot, $qty]) {
        app(RecordStock::class)->handle([
            'product_id' => $ctx['product']->id,
            'store_id' => $ctx['store']->id,
            'stock_movement_id' => $ctx['em']->id,
            'qty' => $qty,
            'lot_id' => $lot->id,
        ]);
    }

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '10',
    ])->assertRedirect();

    $exits = Stock::query()
        ->where('stock_movement_id', $ctx['sm']->id)
        ->orderBy('id')
        ->get();

    expect($exits)->toHaveCount(2)
        ->and($exits[0]->lot_id)->toBe($first->id)
        ->and($exits[0]->qty)->toBe('6.000')
        ->and($exits[0]->result)->toBe('0.000')
        ->and($exits[1]->lot_id)->toBe($second->id)
        ->and($exits[1]->qty)->toBe('4.000')
        ->and($exits[1]->result)->toBe('4.000')
        ->and(StockTotal::query()->where('store_id', $ctx['store']->id)->value('total'))->toBe('4.000');
});

it('traspaso HTTP flag on sin lot_id hereda FIFO 6+4', function () {
    $ctx = lotMoveSetup();
    $first = Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $ctx['product']->id, 'code' => 'TH-1']);
    $second = Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $ctx['product']->id, 'code' => 'TH-2']);
    $destination = Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Destino FIFO HTTP',
    ]);

    foreach ([[$first, '6'], [$second, '8']] as [$lot, $qty]) {
        app(RecordStock::class)->handle([
            'product_id' => $ctx['product']->id,
            'store_id' => $ctx['store']->id,
            'stock_movement_id' => $ctx['em']->id,
            'qty' => $qty,
            'lot_id' => $lot->id,
        ]);
    }

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'stock_movement_id' => $ctx['ta']->id,
        'qty' => '10',
        'origin_store_id' => $ctx['store']->id,
        'destination_store_id' => $destination->id,
    ])->assertRedirect();

    expect(Stock::query()->where('store_id', $ctx['store']->id)->where('lot_id', $first->id)->orderByDesc('id')->value('result'))->toBe('0.000')
        ->and(Stock::query()->where('store_id', $ctx['store']->id)->where('lot_id', $second->id)->orderByDesc('id')->value('result'))->toBe('4.000')
        ->and(Stock::query()->where('store_id', $destination->id)->where('lot_id', $first->id)->value('result'))->toBe('6.000')
        ->and(Stock::query()->where('store_id', $destination->id)->where('lot_id', $second->id)->value('result'))->toBe('4.000')
        ->and(StockTotal::query()->where('store_id', $ctx['store']->id)->value('total'))->toBe('4.000')
        ->and(StockTotal::query()->where('store_id', $destination->id)->value('total'))->toBe('10.000');
});
