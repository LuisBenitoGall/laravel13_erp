<?php

use App\Domains\Admin\Actions\DisableModuleForCompany;
use App\Domains\Admin\Actions\SetDefaultUnit;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\StockMovement;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Actions\CreateLot;
use App\Domains\Inventory\Actions\DeleteLot;
use App\Domains\Inventory\Actions\RecordStock;
use App\Domains\Inventory\Enums\StoreStatus;
use App\Domains\Inventory\Models\Lot;
use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Models\StoreZone;
use Database\Seeders\AdminCatalogSeeder;
use Database\Seeders\StockMovementsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/InventoryTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

function lotCrudSetup(): array
{
    test()->seed(AdminCatalogSeeder::class);
    test()->seed(StockMovementsSeeder::class);

    $company = Company::factory()->create();
    $unit = Unit::factory()->create();
    app(SetDefaultUnit::class)->handle($unit);

    $product = Product::factory()->physical()->create([
        'company_id' => $company->id,
        'stock_management' => true,
        'batch_management' => true,
        'name' => 'Tornillo lotes',
        'manual_ref' => 'REF-L',
    ]);
    $store = Store::factory()->create([
        'company_id' => $company->id,
        'name' => 'Nave lotes',
    ]);
    $em = StockMovement::query()->where('acronym', 'EM')->firstOrFail();
    $sm = StockMovement::query()->where('acronym', 'SM')->firstOrFail();

    actingLotsUser($company);

    return compact('company', 'unit', 'product', 'store', 'em', 'sm');
}

function lotCrudEntry(array $ctx, Lot $lot, string $qty = '5', ?Store $store = null): Stock
{
    return app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => ($store ?? $ctx['store'])->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => $qty,
        'lot_id' => $lot->id,
    ]);
}

function lotCrudOut(array $ctx, Lot $lot, string $qty, ?Store $store = null): Stock
{
    return app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => ($store ?? $ctx['store'])->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => $qty,
        'lot_id' => $lot->id,
    ]);
}

/**
 * @param  list<array{field: string, type: string, value: mixed}>  $filter
 * @param  list<array{field: string, dir: string}>  $sort
 * @return array<string, mixed>
 */
function lotCrudTableQuery(array $filter = [], array $sort = []): array
{
    $params = [];

    if ($filter !== []) {
        $params['filter'] = json_encode($filter);
    }

    if ($sort !== []) {
        $params['sort'] = json_encode($sort);
    }

    return $params;
}

it('migración lots unique y code siguen vigentes', function () {
    expect(Schema::hasTable('lots'))->toBeTrue()
        ->and(Schema::hasColumn('lots', 'code'))->toBeTrue()
        ->and(Schema::hasColumn('lots', 'deleted_at'))->toBeTrue();
});

it('expone rutas de Lotes bajo /admin/stocks/lots sin edit ni update', function () {
    expect(Route::has('stocks.lots.index'))->toBeTrue()
        ->and(Route::has('stocks.lots.create'))->toBeTrue()
        ->and(Route::has('stocks.lots.store'))->toBeTrue()
        ->and(Route::has('stocks.lots.table'))->toBeTrue()
        ->and(Route::has('stocks.lots.products.lots'))->toBeTrue()
        ->and(Route::has('stocks.lots.history'))->toBeTrue()
        ->and(Route::has('stocks.lots.history.table'))->toBeTrue()
        ->and(Route::has('stocks.lots.destroy'))->toBeTrue()
        ->and(Route::has('stocks.lots.edit'))->toBeFalse()
        ->and(Route::has('stocks.lots.update'))->toBeFalse()
        ->and(route('stocks.lots.index', absolute: false))->toBe('/admin/stocks/lots')
        ->and(route('stocks.lots.create', absolute: false))->toBe('/admin/stocks/lots/create')
        ->and(route('stocks.lots.history', 1, absolute: false))->toBe('/admin/stocks/lots/1/history');

    $methods = collect(Route::getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'admin/stocks/lots'))
        ->flatMap(fn ($route) => $route->methods())
        ->unique()
        ->values();

    expect($methods)->not->toContain('PUT')
        ->and($methods)->not->toContain('PATCH');
});

it('Index Inertia usa Inventory/Lots/Index y flags can del controller', function () {
    lotCrudSetup();

    $this->get(route('stocks.lots.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Lots/Index')
            ->where('can.create', true)
            ->where('can.delete', true)
            ->where('can.viewAny', true));
});

it('sin lots.view el Index responde 403', function () {
    $ctx = lotCrudSetup();
    actingLotsUser($ctx['company'], ['stocks.access', 'lots.viewAny']);

    $this->get(route('stocks.lots.index'))->assertForbidden();
    $this->getJson(route('stocks.lots.table'))->assertForbidden();
});

it('table lista solo productos con flags y lots_count de vivos', function () {
    $ctx = lotCrudSetup();
    $plain = Product::factory()->physical()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => true,
        'batch_management' => false,
        'name' => 'Sin lotes',
    ]);
    $noStock = Product::factory()->physical()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => false,
        'batch_management' => true,
        'name' => 'Sin stock',
    ]);
    $trashedProduct = Product::factory()->physical()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => true,
        'batch_management' => true,
        'name' => 'Producto borrado',
    ]);
    $trashedProduct->delete();
    $empty = Product::factory()->physical()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => true,
        'batch_management' => true,
        'name' => 'Con flag vacío',
    ]);
    $live = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'L-1',
    ]);
    $trashed = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'L-2',
    ]);
    $trashed->delete();

    $rows = collect($this->getJson(route('stocks.lots.table'))->assertOk()->json('data'));

    expect($rows->pluck('id')->all())->toContain($ctx['product']->id)
        ->and($rows->pluck('id')->all())->toContain($empty->id)
        ->and($rows->pluck('id')->all())->not->toContain($plain->id)
        ->and($rows->pluck('id')->all())->not->toContain($noStock->id)
        ->and($rows->pluck('id')->all())->not->toContain($trashedProduct->id)
        ->and($rows->firstWhere('id', $ctx['product']->id)['lots_count'])->toBe(1)
        ->and($rows->firstWhere('id', $empty->id)['lots_count'])->toBe(0)
        ->and($rows->firstWhere('id', $ctx['product']->id)['product_ref'])->toBe('REF-L')
        ->and($rows->firstWhere('id', $ctx['product']->id))->not->toHaveKey('lots')
        ->and($live->code)->toBe('L-1');
});

it('table ordena por defecto, filtra y ordena por columnas whitelist', function () {
    $ctx = lotCrudSetup();
    $second = Product::factory()->physical()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => true,
        'batch_management' => true,
        'name' => 'Arandela',
        'manual_ref' => 'REF-A',
    ]);
    $third = Product::factory()->physical()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => true,
        'batch_management' => true,
        'name' => 'Tuerca',
        'manual_ref' => 'REF-T',
    ]);
    Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $ctx['product']->id, 'code' => 'L-1']);
    Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $second->id, 'code' => 'L-2']);
    Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $second->id, 'code' => 'L-3']);

    $default = $this->getJson(route('stocks.lots.table'))->assertOk()->json('data');
    expect(collect($default)->pluck('product_name')->all())->toBe(['Arandela', 'Tornillo lotes', 'Tuerca']);

    $this->getJson(route('stocks.lots.table', lotCrudTableQuery(
        filter: [['field' => 'product_name', 'type' => 'like', 'value' => 'Torn']],
    )))->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $ctx['product']->id);

    $this->getJson(route('stocks.lots.table', lotCrudTableQuery(
        filter: [['field' => 'product_ref', 'type' => 'like', 'value' => 'REF-A']],
    )))->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $second->id);

    $this->getJson(route('stocks.lots.table', lotCrudTableQuery(
        filter: [['field' => 'search', 'type' => 'like', 'value' => 'REF-T']],
    )))->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $third->id);

    $byCount = $this->getJson(route('stocks.lots.table', lotCrudTableQuery(
        sort: [['field' => 'lots_count', 'dir' => 'desc']],
    )))->assertOk()->json('data');
    expect($byCount[0]['id'])->toBe($second->id)
        ->and($byCount[0]['lots_count'])->toBe(2);

    $byRef = $this->getJson(route('stocks.lots.table', lotCrudTableQuery(
        sort: [['field' => 'product_ref', 'dir' => 'desc']],
    )))->assertOk()->json('data');
    expect($byRef[0]['product_ref'])->toBe('REF-T');
});

it('sublíneas JSON y orden LOWER(code)', function () {
    $ctx = lotCrudSetup();
    Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $ctx['product']->id, 'code' => 'b']);
    Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $ctx['product']->id, 'code' => 'A']);
    Lot::factory()->create(['company_id' => $ctx['company']->id, 'product_id' => $ctx['product']->id, 'code' => '01']);

    $payload = $this->getJson(route('stocks.lots.products.lots', $ctx['product']))
        ->assertOk()
        ->json();

    expect($payload)->toHaveKey('data')
        ->and($payload)->not->toHaveKey('can')
        ->and(collect($payload['data'])->pluck('code')->all())->toBe(['01', 'A', 'b'])
        ->and($payload['data'][0])->toHaveKeys(['id', 'code', 'created_at', 'balance', 'locations', 'can_delete'])
        ->and($payload['data'][0])->not->toHaveKey('viewAny')
        ->and($payload['data'][0]['balance'])->toBe('0.000')
        ->and($payload['data'][0]['locations'])->toBe([]);
});

it('sublíneas 404 de producto ajeno, trashed o sin flag', function () {
    $ctx = lotCrudSetup();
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

    $this->getJson(route('stocks.lots.products.lots', $plain))->assertNotFound();
    $this->getJson(route('stocks.lots.products.lots', $noStock))->assertNotFound();
    $this->getJson(route('stocks.lots.products.lots', $trashed))->assertNotFound();
    $this->getJson(route('stocks.lots.products.lots', $foreign))->assertNotFound();
});

it('Create ofrece productos elegibles y el alta nace vacía', function () {
    $ctx = lotCrudSetup();

    Product::factory()->physical()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => true,
        'batch_management' => false,
    ]);
    Product::factory()->physical()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => false,
        'batch_management' => true,
    ]);
    $trashedProduct = Product::factory()->physical()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => true,
        'batch_management' => true,
    ]);
    $trashedProduct->delete();
    $otherCompany = Company::factory()->create();
    Product::factory()->physical()->create([
        'company_id' => $otherCompany->id,
        'stock_management' => true,
        'batch_management' => true,
    ]);

    $this->get(route('stocks.lots.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Lots/Create')
            ->has('products', 1)
            ->where('products.0.id', $ctx['product']->id)
            ->where('products.0.ref', 'REF-L'));

    $before = $this->getJson(route('stocks.lots.table'))
        ->assertOk()
        ->json('data.0.lots_count');

    $this->post(route('stocks.lots.store'), [
        'product_id' => $ctx['product']->id,
        'code' => '  Ab-1  ',
    ])->assertRedirect(route('stocks.lots.index'))
        ->assertSessionHas('success', __('lote_creado'));

    $lot = Lot::query()->where('product_id', $ctx['product']->id)->firstOrFail();

    expect($before)->toBe(0)
        ->and($lot->company_id)->toBe($ctx['company']->id)
        ->and($lot->code)->toBe('Ab-1')
        ->and(Stock::query()->where('lot_id', $lot->id)->count())->toBe(0)
        ->and($this->getJson(route('stocks.lots.table'))->assertOk()->json('data.0.lots_count'))->toBe(1);
});

it('rechaza código 1, inválidos y duplicado CI; acepta 01', function () {
    $ctx = lotCrudSetup();
    Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'L-1',
    ]);

    $this->post(route('stocks.lots.store'), [
        'product_id' => $ctx['product']->id,
        'code' => '1',
    ])->assertSessionHasErrors(['code' => __('kardex_lote_codigo_reservado')]);

    foreach (['', '   ', 'L 1', 'código', 'A.B', 'A/B', 'A+B', str_repeat('A', 51)] as $invalid) {
        $this->post(route('stocks.lots.store'), [
            'product_id' => $ctx['product']->id,
            'code' => $invalid,
        ])->assertSessionHasErrors('code');
    }

    $this->post(route('stocks.lots.store'), [
        'product_id' => $ctx['product']->id,
    ])->assertSessionHasErrors('code');

    $this->post(route('stocks.lots.store'), [
        'product_id' => $ctx['product']->id,
        'code' => 'L-1',
    ])->assertSessionHasErrors('code');

    $this->post(route('stocks.lots.store'), [
        'product_id' => $ctx['product']->id,
        'code' => 'l-1',
    ])->assertSessionHasErrors('code');

    foreach (['01', 'Z', '-1', '_1', '10', str_repeat('B', 50)] as $valid) {
        $this->post(route('stocks.lots.store'), [
            'product_id' => $ctx['product']->id,
            'code' => $valid,
        ])->assertRedirect(route('stocks.lots.index'));
    }

    expect(Lot::query()->where('product_id', $ctx['product']->id)->count())->toBe(7);
});

it('restaura un lote soft-deleted con el mismo id e histórico', function () {
    $ctx = lotCrudSetup();
    $lot = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'L-2',
    ]);
    lotCrudEntry($ctx, $lot, '4');
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '4',
        'lot_id' => $lot->id,
    ]);
    $createdAt = $lot->created_at?->toIso8601String();
    $lot->delete();

    $this->post(route('stocks.lots.store'), [
        'product_id' => $ctx['product']->id,
        'code' => 'l-2',
    ])->assertRedirect(route('stocks.lots.index'));

    $restored = Lot::withTrashed()->findOrFail($lot->id);

    expect($restored->trashed())->toBeFalse()
        ->and($restored->code)->toBe('L-2')
        ->and($restored->created_at?->toIso8601String())->toBe($createdAt)
        ->and(Stock::query()->where('lot_id', $lot->id)->count())->toBe(2)
        ->and(Lot::withTrashed()->where('product_id', $ctx['product']->id)->count())->toBe(1);
});

it('el mismo código en otro producto o company no colisiona', function () {
    $ctx = lotCrudSetup();
    $otherProduct = Product::factory()->physical()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => true,
        'batch_management' => true,
    ]);
    Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $otherProduct->id,
        'code' => 'L-1',
    ]);
    $otherCompany = Company::factory()->create();
    $foreignProduct = Product::factory()->physical()->create([
        'company_id' => $otherCompany->id,
        'stock_management' => true,
        'batch_management' => true,
    ]);
    $foreignLot = Lot::factory()->create([
        'company_id' => $otherCompany->id,
        'product_id' => $foreignProduct->id,
        'code' => 'L-1',
    ]);

    $this->post(route('stocks.lots.store'), [
        'product_id' => $ctx['product']->id,
        'code' => 'L-1',
    ])->assertRedirect(route('stocks.lots.index'));

    expect(Lot::query()->where('product_id', $ctx['product']->id)->count())->toBe(1)
        ->and(Lot::withoutGlobalScopes()->whereKey($foreignLot->id)->value('code'))->toBe('L-1');
});

it('restore no cruza producto ni company', function () {
    $ctx = lotCrudSetup();
    $otherProduct = Product::factory()->physical()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => true,
        'batch_management' => true,
    ]);
    $sameProduct = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'P-A',
    ]);
    $sameProduct->delete();

    $this->post(route('stocks.lots.store'), [
        'product_id' => $otherProduct->id,
        'code' => 'P-A',
    ])->assertRedirect(route('stocks.lots.index'));

    $otherLot = Lot::query()->where('product_id', $otherProduct->id)->where('code', 'P-A')->firstOrFail();

    expect($otherLot->id)->not->toBe($sameProduct->id)
        ->and(Lot::withTrashed()->whereKey($sameProduct->id)->firstOrFail()->trashed())->toBeTrue();

    $otherCompany = Company::factory()->create();
    $foreignProduct = Product::factory()->physical()->create([
        'company_id' => $otherCompany->id,
        'stock_management' => true,
        'batch_management' => true,
    ]);
    $foreignLot = Lot::factory()->create([
        'company_id' => $otherCompany->id,
        'product_id' => $foreignProduct->id,
        'code' => 'FREST',
    ]);
    $foreignLot->delete();

    $this->post(route('stocks.lots.store'), [
        'product_id' => $ctx['product']->id,
        'code' => 'FREST',
    ])->assertRedirect(route('stocks.lots.index'));

    $ownLot = Lot::query()->where('product_id', $ctx['product']->id)->where('code', 'FREST')->firstOrFail();

    expect($ownLot->id)->not->toBe($foreignLot->id)
        ->and(Lot::withoutGlobalScopes()->withTrashed()->whereKey($foreignLot->id)->firstOrFail()->trashed())->toBeTrue();
});

it('unique de BD en CreateLot se traduce en ValidationException en code', function () {
    $ctx = lotCrudSetup();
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
            'code' => 'RACE',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    });

    $caught = null;

    try {
        app(CreateLot::class)->handle([
            'product_id' => $ctx['product']->id,
            'code' => 'RACE',
        ]);
    } catch (ValidationException $exception) {
        $caught = $exception;
    } finally {
        $active = false;
    }

    expect($inserted)->toBeTrue()
        ->and($caught)->toBeInstanceOf(ValidationException::class)
        ->and($caught?->errors())->toHaveKey('code');
});

it('store con producto inválido o sin flags falla en product_id', function () {
    $ctx = lotCrudSetup();
    $other = Company::factory()->create();
    $foreign = Product::factory()->physical()->create([
        'company_id' => $other->id,
        'stock_management' => true,
        'batch_management' => true,
    ]);
    $noBatch = Product::factory()->physical()->create([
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

    $this->post(route('stocks.lots.store'), [
        'product_id' => $foreign->id,
        'code' => 'L-9',
    ])->assertSessionHasErrors('product_id');

    foreach ([$noBatch->id, $noStock->id, $trashed->id, 999999] as $invalidProductId) {
        $this->post(route('stocks.lots.store'), [
            'product_id' => $invalidProductId,
            'code' => 'L-9',
        ])->assertSessionHasErrors('product_id');
    }

    $this->post(route('stocks.lots.store'), [
        'code' => 'L-9',
    ])->assertSessionHasErrors('product_id');

    expect(Lot::query()->count())->toBe(0);
});

it('borra lote vacío y rechaza saldo, negativo y +5/-5 con error lot', function () {
    $ctx = lotCrudSetup();
    $empty = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'VAC',
    ]);

    $this->from(route('stocks.lots.index'))
        ->delete(route('stocks.lots.destroy', $empty))
        ->assertRedirect(route('stocks.lots.index'));

    expect(Lot::query()->whereKey($empty->id)->exists())->toBeFalse()
        ->and(Lot::withTrashed()->whereKey($empty->id)->exists())->toBeTrue();

    $this->delete(route('stocks.lots.destroy', $empty))->assertNotFound();
    $this->get(route('stocks.lots.history', $empty))->assertNotFound();
    $this->getJson(route('stocks.lots.history.table', $empty))->assertNotFound();

    $withStock = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'POS',
    ]);
    lotCrudEntry($ctx, $withStock, '5');

    $this->from(route('stocks.lots.index'))
        ->delete(route('stocks.lots.destroy', $withStock))
        ->assertSessionHasErrors('lot');
    expect(Lot::query()->whereKey($withStock->id)->exists())->toBeTrue();

    $negative = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'NEG',
    ]);
    lotCrudEntry($ctx, $negative, '1');
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '3',
        'lot_id' => $negative->id,
    ]);

    $this->from(route('stocks.lots.index'))
        ->delete(route('stocks.lots.destroy', $negative))
        ->assertSessionHasErrors('lot');

    $split = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'SPL',
    ]);
    $storeB = Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Nave B lotes',
    ]);
    lotCrudEntry($ctx, $split, '5');
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $storeB->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '5',
        'lot_id' => $split->id,
    ]);

    $this->from(route('stocks.lots.index'))
        ->delete(route('stocks.lots.destroy', $split))
        ->assertSessionHasErrors('lot');
    expect(Lot::query()->whereKey($split->id)->exists())->toBeTrue();
});

it('borra lote con histórico si el saldo es 0 y conserva las líneas', function () {
    $ctx = lotCrudSetup();
    $lot = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'HIST0',
    ]);
    lotCrudEntry($ctx, $lot, '5');
    lotCrudOut($ctx, $lot, '5');

    expect(Stock::query()->where('lot_id', $lot->id)->count())->toBe(2);

    $this->delete(route('stocks.lots.destroy', $lot))
        ->assertRedirect(route('stocks.lots.index'))
        ->assertSessionHas('success', __('lote_eliminado'));

    expect(Lot::query()->whereKey($lot->id)->exists())->toBeFalse()
        ->and(Lot::withTrashed()->whereKey($lot->id)->exists())->toBeTrue()
        ->and(Stock::query()->where('lot_id', $lot->id)->count())->toBe(2);
});

it('actor sin create no crea y sin delete no borra', function () {
    $ctx = lotCrudSetup();
    $lot = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'RO',
    ]);
    actingLotsUser($ctx['company'], ['stocks.access', 'lots.view', 'lots.viewAny']);

    $this->post(route('stocks.lots.store'), [
        'product_id' => $ctx['product']->id,
        'code' => 'NOPE',
    ])->assertForbidden();

    $this->delete(route('stocks.lots.destroy', $lot))->assertForbidden();

    expect(Lot::query()->whereKey($lot->id)->exists())->toBeTrue()
        ->and(Lot::query()->where('code', 'NOPE')->exists())->toBeFalse();
});

it('actor con lots.delete sin lots.view puede borrar lote vacío', function () {
    $ctx = lotCrudSetup();
    $lot = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'DELONLY',
    ]);
    actingLotsUser($ctx['company'], ['stocks.access', 'lots.delete']);

    $this->get(route('stocks.lots.index'))->assertForbidden();

    $this->delete(route('stocks.lots.destroy', $lot))
        ->assertRedirect(route('stocks.lots.index'));

    expect(Lot::query()->whereKey($lot->id)->exists())->toBeFalse()
        ->and(Lot::withTrashed()->whereKey($lot->id)->exists())->toBeTrue();
});

it('histórico de lote solo muestra sus líneas y 404 tenant', function () {
    $ctx = lotCrudSetup();
    $lot = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'H-1',
    ]);
    $other = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'H-2',
    ]);
    $storeB = Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Nave hist B',
    ]);
    lotCrudEntry($ctx, $lot, '2');
    lotCrudEntry($ctx, $lot, '3', $storeB);
    lotCrudEntry($ctx, $other, '9');

    $this->get(route('stocks.lots.history', $lot))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Inventory/History')
            ->where('lot.id', $lot->id)
            ->where('lot.code', 'H-1')
            ->where('product.id', $ctx['product']->id));

    $rows = $this->getJson(route('stocks.lots.history.table', $lot))->assertOk()->json('data');

    expect($rows)->toHaveCount(2)
        ->and(collect($rows)->pluck('store_name')->sort()->values()->all())->toBe(['Nave hist B', 'Nave lotes'])
        ->and($rows[0])->not->toHaveKey('lot_id');

    $foreignCompany = Company::factory()->create();
    $foreignProduct = Product::factory()->physical()->create([
        'company_id' => $foreignCompany->id,
        'stock_management' => true,
        'batch_management' => true,
    ]);
    $foreignLot = Lot::factory()->create([
        'company_id' => $foreignCompany->id,
        'product_id' => $foreignProduct->id,
        'code' => 'FX',
    ]);

    $this->get(route('stocks.lots.history', $foreignLot))->assertNotFound();
    $this->delete(route('stocks.lots.destroy', $foreignLot))->assertNotFound();
    expect(Lot::withoutGlobalScopes()->whereKey($foreignLot->id)->exists())->toBeTrue();
});

it('actor con lots.view y lots.viewAny ve Index e histórico y no crea ni borra', function () {
    $ctx = lotCrudSetup();
    $lot = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'P-1',
    ]);
    actingLotsUser($ctx['company'], ['stocks.access', 'lots.view', 'lots.viewAny']);

    $this->get(route('stocks.lots.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('can.create', false)
            ->where('can.delete', false)
            ->where('can.viewAny', true));
    $this->get(route('stocks.lots.history', $lot))->assertOk();
    $this->getJson(route('stocks.lots.history.table', $lot))->assertOk();
    $this->get(route('stocks.lots.create'))->assertForbidden();
    $this->post(route('stocks.lots.store'), [
        'product_id' => $ctx['product']->id,
        'code' => 'P-3',
    ])->assertForbidden();
    $this->delete(route('stocks.lots.destroy', $lot))->assertForbidden();
    expect(Lot::query()->whereKey($lot->id)->exists())->toBeTrue();
});

it('sin lots.viewAny no autoriza el histórico', function () {
    $ctx = lotCrudSetup();
    $lot = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'P-2',
    ]);
    actingLotsUser($ctx['company'], ['stocks.access', 'lots.view']);

    $this->get(route('stocks.lots.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('can.viewAny', false));
    $this->get(route('stocks.lots.history', $lot))->assertForbidden();
    $this->getJson(route('stocks.lots.history.table', $lot))->assertForbidden();
});

it('actor solo con lots.viewAny ve el histórico pero no Index ni sublíneas', function () {
    $ctx = lotCrudSetup();
    $lot = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'VA',
    ]);
    actingLotsUser($ctx['company'], ['stocks.access', 'lots.viewAny']);

    $this->get(route('stocks.lots.history', $lot))->assertOk();
    $this->getJson(route('stocks.lots.history.table', $lot))->assertOk();
    $this->get(route('stocks.lots.index'))->assertForbidden();
    $this->getJson(route('stocks.lots.table'))->assertForbidden();
    $this->getJson(route('stocks.lots.products.lots', $ctx['product']))->assertForbidden();
});

it('V-21 bloquea Lotes si stocks está apagado', function () {
    $ctx = lotCrudSetup();
    $lot = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'V-21',
    ]);
    app(DisableModuleForCompany::class)->handle($ctx['company'], Module::query()->where('slug', 'stocks')->firstOrFail());

    $this->get(route('stocks.lots.index'))->assertForbidden();
    $this->getJson(route('stocks.lots.table'))->assertForbidden();
    $this->get(route('stocks.lots.create'))->assertForbidden();
    $this->post(route('stocks.lots.store'), [
        'product_id' => $ctx['product']->id,
        'code' => 'OFF',
    ])->assertForbidden();
    $this->getJson(route('stocks.lots.products.lots', $ctx['product']))->assertForbidden();
    $this->get(route('stocks.lots.history', $lot))->assertForbidden();
    $this->getJson(route('stocks.lots.history.table', $lot))->assertForbidden();
    $this->delete(route('stocks.lots.destroy', $lot))->assertForbidden();
});

it('locations incluye almacén Inactive y can_delete exige vacío y permiso', function () {
    $ctx = lotCrudSetup();
    $lot = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'LOC',
    ]);
    lotCrudEntry($ctx, $lot, '7');
    $ctx['store']->forceFill(['status' => StoreStatus::Inactive])->save();

    $row = $this->getJson(route('stocks.lots.products.lots', $ctx['product']))->assertOk()->json('data.0');

    expect($row['balance'])->toBe('7.000')
        ->and($row['locations'][0]['store_id'])->toBe($ctx['store']->id)
        ->and($row['can_delete'])->toBeFalse();

    actingLotsUser($ctx['company'], ['stocks.access', 'lots.view']);
    $guestRow = $this->getJson(route('stocks.lots.products.lots', $ctx['product']))->assertOk()->json('data.0');
    expect($guestRow['can_delete'])->toBeFalse();
});

it('sublineas suman saldo por almacen, ordenan ubicaciones y excluyen trashed', function () {
    $ctx = lotCrudSetup();
    $lot = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'BAL',
    ]);
    $storeA = Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Nave A saldo',
    ]);
    $storeB = Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Nave Z saldo',
    ]);
    $storeZero = Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Nave cero',
    ]);
    $storeDeleted = Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Nave borrada',
    ]);

    lotCrudEntry($ctx, $lot, '4', $storeA);
    lotCrudEntry($ctx, $lot, '7', $storeB);
    lotCrudEntry($ctx, $lot, '2', $storeZero);
    lotCrudOut($ctx, $lot, '2', $storeZero);
    lotCrudEntry($ctx, $lot, '5', $storeDeleted);
    $storeDeleted->delete();

    $row = $this->getJson(route('stocks.lots.products.lots', $ctx['product']))->assertOk()->json('data.0');

    expect($row['balance'])->toBe('16.000')
        ->and($row['locations'])->toBe([
            ['store_id' => $storeA->id, 'store_name' => 'Nave A saldo', 'balance' => '4.000'],
            ['store_id' => $storeB->id, 'store_name' => 'Nave Z saldo', 'balance' => '7.000'],
        ])
        ->and($row['can_delete'])->toBeFalse();

    $negative = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'NEGROW',
    ]);
    lotCrudOut($ctx, $negative, '3', $storeA);
    $empty = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'EMPTYROW',
    ]);

    $rows = collect($this->getJson(route('stocks.lots.products.lots', $ctx['product']))
        ->assertOk()
        ->json('data'))->keyBy('id');

    expect($rows[$negative->id]['balance'])->toBe('-3.000')
        ->and($rows[$negative->id]['can_delete'])->toBeFalse()
        ->and($rows[$empty->id]['balance'])->toBe('0.000')
        ->and($rows[$empty->id]['locations'])->toBe([])
        ->and($rows[$empty->id]['can_delete'])->toBeTrue();

    actingLotsUser($ctx['company'], ['stocks.access', 'lots.view']);
    $rows = collect($this->getJson(route('stocks.lots.products.lots', $ctx['product']))
        ->assertOk()
        ->json('data'))->keyBy('id');

    expect($rows[$lot->id]['can_delete'])->toBeFalse();
});

it('DeleteLot directo lanza ValidationException en lot si no está vacío', function () {
    $ctx = lotCrudSetup();
    $lot = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'DIR',
    ]);
    lotCrudEntry($ctx, $lot, '2');

    expect(fn () => app(DeleteLot::class)->handle($lot))
        ->toThrow(ValidationException::class);

    try {
        app(DeleteLot::class)->handle($lot);
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('lot');
    }

    expect(Lot::query()->whereKey($lot->id)->exists())->toBeTrue();

    $empty = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'DIREMPTY',
    ]);

    app(DeleteLot::class)->handle($empty);

    expect(Lot::query()->whereKey($empty->id)->exists())->toBeFalse()
        ->and(Lot::withTrashed()->whereKey($empty->id)->exists())->toBeTrue();
});

it('CreateLot directo valida producto, flags, código y bootstrap', function () {
    $ctx = lotCrudSetup();
    $plainBatch = Product::factory()->physical()->create([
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
    $otherCompany = Company::factory()->create();
    $foreign = Product::factory()->physical()->create([
        'company_id' => $otherCompany->id,
        'stock_management' => true,
        'batch_management' => true,
    ]);

    foreach ([$plainBatch->id, $noStock->id, $trashed->id, $foreign->id, 999999] as $badProduct) {
        try {
            app(CreateLot::class)->handle([
                'product_id' => $badProduct,
                'code' => 'L-9',
            ]);
            $this->fail('Se esperaba ValidationException para product_id '.$badProduct);
        } catch (ValidationException $exception) {
            expect($exception->errors())->toHaveKey('product_id');
        }
    }

    foreach (['1', 'A.B', 'A B', str_repeat('A', 51)] as $badCode) {
        try {
            app(CreateLot::class)->handle([
                'product_id' => $ctx['product']->id,
                'code' => $badCode,
            ]);
            $this->fail('Se esperaba ValidationException para code '.$badCode);
        } catch (ValidationException $exception) {
            expect($exception->errors())->toHaveKey('code');
        }
    }

    app(CreateLot::class)->handle([
        'product_id' => $ctx['product']->id,
        'code' => 'L-9',
    ]);

    try {
        app(CreateLot::class)->handle([
            'product_id' => $ctx['product']->id,
            'code' => 'l-9',
        ]);
        $this->fail('Se esperaba ValidationException para duplicado CI');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('code');
    }

    $startup = app(CreateLot::class)->handle([
        'product_id' => $plainBatch->id,
        'code' => Lot::STARTUP_CODE,
    ], systemBootstrap: true);

    $again = app(CreateLot::class)->handle([
        'product_id' => $plainBatch->id,
        'code' => Lot::STARTUP_CODE,
    ], systemBootstrap: true);

    expect($startup->code)->toBe(Lot::STARTUP_CODE)
        ->and($again->id)->toBe($startup->id)
        ->and(Lot::query()->whereKey($startup->id)->exists())->toBeTrue();
});

it('filtros y orden del histórico de lote quedan acotados al lote', function () {
    $ctx = lotCrudSetup();
    $lot = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'FH',
    ]);
    $other = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'FHO',
    ]);
    $storeB = Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Nave filtro B',
    ]);
    $mapped = Store::factory()->hasMap()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Nave filtro Mapa',
    ]);
    $zone = StoreZone::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
    ]);
    $bin = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
        'store_zone_id' => $zone->id,
        'code' => 'B-02',
    ]);

    $old = lotCrudEntry($ctx, $lot, '5');
    Stock::query()->whereKey($old->id)->update(['created_at' => '2026-01-10 08:00:00']);
    $exit = lotCrudOut($ctx, $lot, '1');
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $mapped->id,
        'store_bin_id' => $bin->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '3',
        'lot_id' => $lot->id,
    ]);
    lotCrudEntry($ctx, $other, '9', $storeB);

    $this->getJson(route('stocks.lots.history.table', array_merge(
        [$lot],
        lotCrudTableQuery(filter: [[
            'field' => 'created_at',
            'type' => 'date_between',
            'value' => ['from' => '2026-01-01', 'to' => '2026-01-31'],
        ]]),
    )))->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $old->id);

    $this->getJson(route('stocks.lots.history.table', array_merge(
        [$lot],
        lotCrudTableQuery(filter: [['field' => 'store_name', 'type' => 'like', 'value' => 'filtro Mapa']]),
    )))->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.store_name', 'Nave filtro Mapa');

    $this->getJson(route('stocks.lots.history.table', array_merge(
        [$lot],
        lotCrudTableQuery(filter: [['field' => 'movement_name', 'type' => 'like', 'value' => $ctx['sm']->name]]),
    )))->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $exit->id);

    $this->getJson(route('stocks.lots.history.table', array_merge(
        [$lot],
        lotCrudTableQuery(filter: [['field' => 'bin_code', 'type' => 'like', 'value' => 'B-02']]),
    )))->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.bin_code', 'B-02');

    $this->getJson(route('stocks.lots.history.table', array_merge(
        [$lot],
        lotCrudTableQuery(filter: [['field' => 'quantity', 'type' => '=', 'value' => '-1']]),
    )))->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.quantity', '-1.000');

    $this->getJson(route('stocks.lots.history.table', array_merge(
        [$lot],
        lotCrudTableQuery(filter: [['field' => 'result', 'type' => '=', 'value' => '4']]),
    )))->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $exit->id);

    $this->getJson(route('stocks.lots.history.table', array_merge(
        [$lot],
        lotCrudTableQuery(filter: [['field' => 'search', 'type' => 'like', 'value' => 'B-02']]),
    )))->assertOk()
        ->assertJsonPath('total', 1);

    $sorted = $this->getJson(route('stocks.lots.history.table', array_merge(
        [$lot],
        lotCrudTableQuery(sort: [['field' => 'created_at', 'dir' => 'asc']]),
    )))->assertOk()->json('data');

    expect($sorted[0]['id'])->toBe($old->id)
        ->and(collect($sorted)->pluck('id')->all())->not->toContain(Stock::query()->where('lot_id', $other->id)->value('id'));
});

it('UI de Lotes y puesto cumple el contrato sin acciones extra', function () {
    $index = (string) file_get_contents(resource_path('js/Pages/Inventory/Lots/Index.tsx'));
    $create = (string) file_get_contents(resource_path('js/Pages/Inventory/Lots/Create.tsx'));
    $history = (string) file_get_contents(resource_path('js/Pages/Inventory/Inventory/History.tsx'));
    $form = (string) file_get_contents(resource_path('js/Pages/Inventory/Inventory/components/InventoryMovementForm.tsx'));

    expect($index)->toContain('ServerTable')
        ->and($index)->toContain('endpoint="/admin/stocks/lots/table"')
        ->and($index)->toContain('/admin/stocks/lots/table')
        ->and($index)->toContain('/admin/stocks/lots/products/')
        ->and($index)->toContain('products/${row.id}/lots')
        ->and($index)->toContain('persistKey="inventory.lots"')
        ->and($index)->toContain('exportable={false}')
        ->and($index)->toContain("field: 'product_name'")
        ->and($index)->toContain("field: 'product_ref'")
        ->and($index)->toContain("field: 'lots_count'")
        ->and($index)->toContain("headerFilterKind: 'string'")
        ->and($index)->toContain("headerFilterKind: 'number'")
        ->and($index)->toContain('canViewAny')
        ->and($index)->toContain('lot.can_delete')
        ->and($index)->toContain('canCreate')
        ->and($index)->toContain('nestedRows')
        ->and($index)->toContain('nestedRows={nestedRows}')
        ->and($index)->toContain('lotes_sin_lotes')
        ->and($index)->toContain('lotes_desplegar')
        ->and($index)->toContain('payload.data')
        ->and($index)->toContain('getJson')
        ->and($index)->toContain("field: 'code'")
        ->and($index)->toContain("field: 'created_at'")
        ->and($index)->toContain('formatDate')
        ->and($index)->toContain("field: 'balance'")
        ->and($index)->toContain('formatDecimal')
        ->and($index)->toContain("formatDecimal(String(cell.getValue() ?? ''), 3")
        ->and($index)->toContain('store_name')
        ->and($index)->toContain('formatDecimal(location.balance, 3')
        ->and($index)->toContain("field: 'locations'")
        ->and($index)->toContain('canViewAny')
        ->and($index)->toContain('router.visit(`/admin/stocks/lots/${lot.id}/history`)')
        ->and($index)->toContain("variant: 'danger'")
        ->and($index)->toContain('/history')
        ->and($index)->toContain('ConfirmDialog')
        ->and($index)->toContain('pendingDelete?.code')
        ->and($index)->toContain('description={pendingDelete?.code}')
        ->and($index)->toContain('setPendingDelete(lot)')
        ->and($index)->toContain('onSuccess: () => {')
        ->and($index)->toContain('setReloadNonce((value) => value + 1)')
        ->and($index)->toContain('setNestedReloadNonce((value) => value + 1)')
        ->and($index)->toContain('reloadNonce={reloadNonce}')
        ->and($index)->toContain('reloadNonce: nestedReloadNonce')
        ->and($index)->toContain('errors?.lot')
        ->and($index)->toContain('errors.lot')
        ->and($index)->not->toContain('usePermissions')
        ->and($index)->not->toContain('RecordEditLayout')
        ->and($index)->not->toContain('rowActions={')
        ->and($index)->not->toContain('<section')
        ->and($index)->not->toContain('<table')
        ->and($index)->not->toContain('expandedId')
        ->and($index)->not->toContain('sublines')
        ->and($index)->not->toContain('loadSublines')
        ->and($index)->not->toContain('refreshKey')
        ->and($index)->not->toContain('key={refreshKey}')
        ->and($index)->not->toContain('tabulator-tables')
        ->and($index)->not->toContain("id: 'expand'")
        ->and($index)->not->toContain('confirm:')

        ->and($create)->toContain('/admin/stocks/lots')
        ->and($create)->toContain('product_id')
        ->and($create)->toContain("t('codigo')")
        ->and($history)->toContain('isLotHistory')
        ->and($history)->toContain('/admin/stocks/lots/')
        ->and($history)->toContain('lote_historico_titulo')
        ->and($history)->not->toContain("field: 'lot")
        ->and($form)->toContain('batchManagement')
        ->and($form)->toContain('canCreateLot')
        ->and($form)->toContain('lot_id')
        ->and($form)->toContain('new_lot_code')
        ->and($form)->toContain('lote_crear');

    $nestedStart = strpos($index, 'const nestedRows = useMemo');
    $nestedEnd = strpos($index, 'const confirmDelete');

    expect($nestedStart)->not->toBeFalse()
        ->and($nestedEnd)->not->toBeFalse();

    $nested = substr($index, (int) $nestedStart, (int) $nestedEnd - (int) $nestedStart);

    expect($nested)->toContain('load: async (row) =>')
        ->and($nested)->toContain('payload.data')
        ->and($nested)->toContain('return payload.data;')
        ->and($nested)->not->toContain('headerFilter')
        ->and($nested)->not->toContain('ajaxURL')
        ->and($nested)->not->toContain('persistKey')
        ->and($nested)->not->toContain('dataTree');
});

it('claves i18n usadas por Lotes y puesto existen en los tres idiomas', function () {
    $files = [
        resource_path('js/Pages/Inventory/Lots/Index.tsx'),
        resource_path('js/Pages/Inventory/Lots/Create.tsx'),
        resource_path('js/Pages/Inventory/Inventory/History.tsx'),
        resource_path('js/Pages/Inventory/Inventory/components/InventoryMovementForm.tsx'),
        resource_path('js/Components/Table/ServerTable.tsx'),
        app_path('Domains/Inventory/Http/Controllers/LotController.php'),
        app_path('Domains/Inventory/Actions/CreateLot.php'),
        app_path('Domains/Inventory/Http/Requests/StoreLotRequest.php'),
        app_path('Domains/Inventory/Support/StockLotRules.php'),
    ];
    $keys = [];

    foreach ($files as $file) {
        $content = (string) file_get_contents($file);
        preg_match_all("/\bt\('([a-z0-9_]+)'/", $content, $uiMatches);
        preg_match_all("/__\('([a-z0-9_]+)'\)/", $content, $phpMatches);
        $keys = array_merge($keys, $uiMatches[1], $phpMatches[1]);
    }

    $keys = array_values(array_unique($keys));

    expect($keys)->not->toBeEmpty();

    foreach (['es', 'en', 'ca'] as $locale) {
        $dict = json_decode((string) file_get_contents(lang_path($locale.'.json')), true, 512, JSON_THROW_ON_ERROR);
        $missing = array_values(array_diff($keys, array_keys($dict)));
        expect($missing)->toBeEmpty("Faltan claves en {$locale}: ".implode(', ', $missing));
    }
});

it('R-TEN-05 el Index de A no lista productos de B', function () {
    $ctx = lotCrudSetup();
    $other = Company::factory()->create();
    Product::factory()->physical()->create([
        'company_id' => $other->id,
        'stock_management' => true,
        'batch_management' => true,
        'name' => 'Ajeno',
    ]);

    $ids = collect($this->getJson(route('stocks.lots.table'))->assertOk()->json('data'))->pluck('id');

    expect($ids->all())->toBe([$ctx['product']->id]);
});

it('sin login las rutas de Lotes redirigen', function () {
    $this->get(route('stocks.lots.index'))->assertRedirect(route('login'));
});
