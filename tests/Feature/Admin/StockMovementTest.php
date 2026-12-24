<?php

use App\Domains\Admin\Actions\SetDefaultUnit;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Enums\StockMovementSign;
use App\Domains\Admin\Enums\StockMovementStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Functionality;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Models\StockMovement;
use App\Domains\Admin\Models\Unit;
use App\Domains\Admin\Services\MenuBuilder;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Actions\RecordStock;
use App\Domains\Inventory\Models\Store;
use App\Models\User;
use Database\Seeders\AdminCatalogSeeder;
use Database\Seeders\StockMovementsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);

    $this->seed(AdminCatalogSeeder::class);

    $this->company = Company::factory()->create();
    enableModuleForCompany($this->company, 'settings');

    $this->user = User::factory()->create();
    Role::findOrCreate('Super Admin');
    $this->user->assignRole('Super Admin');
    actingWithCompany($this->user, $this->company);
});

it('Super Admin abre Index de tipos de movimiento', function () {
    $this->get(route('admin.stock-movements.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Admin/StockMovements/Index'));
});

it('Index tipos sin columna Estado y con Acciones toggle, Edit, Delete', function () {
    $source = (string) file_get_contents(resource_path('js/Pages/Admin/StockMovements/Index.tsx'));

    expect($source)->not->toContain("field: 'status'")
        ->and($source)->not->toContain('tableKey')
        ->and($source)->not->toContain('key={tableKey}')
        ->and($source)->toContain("kind: 'toggle'")
        ->and($source)->toContain('icon: Pencil')
        ->and($source)->toContain('persistKey="admin.stock-movements"')
        ->and($source)->toContain('/admin/settings/stock-movements')
        ->and($source)->toContain('reloadNonce')
        ->and($source)->toContain('deleteJson')
        ->and($source)->toContain('removeRow')
        ->and($source)->toContain('FormHelpScope')
        ->and($source)->toContain('value="stock-movements"');
});

it('Index GET no siembra tipos', function () {
    $before = StockMovement::withTrashed()->count();

    $this->get(route('admin.stock-movements.index'))->assertOk();
    $this->getJson(route('admin.stock-movements.table'))->assertOk();

    expect(StockMovement::withTrashed()->count())->toBe($before);
});

it('sin stock-movements.* las rutas responden 403', function () {
    $before = StockMovement::query()->count();
    $movement = StockMovement::factory()->create();

    actingWithCompany(User::factory()->create(), $this->company);

    $this->get(route('admin.stock-movements.index'))->assertForbidden();
    $this->getJson(route('admin.stock-movements.table'))->assertForbidden();
    $this->post(route('admin.stock-movements.store'), [
        'acronym' => 'XX',
        'name' => 'Nuevo',
        'sign' => 's',
    ])->assertForbidden();
    $this->put(route('admin.stock-movements.update', $movement), ['name' => 'X'])->assertForbidden();
    $this->patch(route('admin.stock-movements.status', $movement))->assertForbidden();
    $this->delete(route('admin.stock-movements.destroy', $movement))->assertForbidden();

    expect(StockMovement::query()->count())->toBe($before + 1);
});

it('V-21 bloquea tipos si el catálogo settings está Inactive', function () {
    $movement = StockMovement::factory()->create(['acronym' => 'VI']);
    Module::query()->where('slug', 'settings')->update(['status' => ModuleStatus::Inactive]);

    $this->get(route('admin.stock-movements.index'))->assertForbidden();
    $this->getJson(route('admin.stock-movements.table'))->assertForbidden();
    $this->post(route('admin.stock-movements.store'), [
        'acronym' => 'IN',
        'name' => 'Inactivo',
        'sign' => 's',
    ])->assertForbidden();
    $this->put(route('admin.stock-movements.update', $movement), ['name' => 'X'])->assertForbidden();
    $this->patch(route('admin.stock-movements.status', $movement))->assertForbidden();
    $this->delete(route('admin.stock-movements.destroy', $movement))->assertForbidden();

    expect(StockMovement::query()->whereKey($movement->id)->exists())->toBeTrue()
        ->and(StockMovement::query()->where('acronym', 'IN')->exists())->toBeFalse();
});

it('redirige tipos a login si no hay sesión', function () {
    $movement = StockMovement::factory()->create(['acronym' => 'GS']);

    auth()->logout();

    $this->get(route('admin.stock-movements.index'))->assertRedirect(route('login'));
    $this->getJson(route('admin.stock-movements.table'))->assertUnauthorized();
    $this->post(route('admin.stock-movements.store'), [
        'acronym' => 'GU',
        'name' => 'Guest',
        'sign' => 's',
    ])->assertRedirect(route('login'));
    $this->put(route('admin.stock-movements.update', $movement), ['name' => 'X'])->assertRedirect(route('login'));
    $this->patch(route('admin.stock-movements.status', $movement))->assertRedirect(route('login'));
    $this->delete(route('admin.stock-movements.destroy', $movement))->assertRedirect(route('login'));

    expect(StockMovement::query()->whereKey($movement->id)->exists())->toBeTrue()
        ->and(StockMovement::query()->where('acronym', 'GU')->exists())->toBeFalse();
});

it('usuario no SA con stock-movements.view no entra a settings AdminOnly', function () {
    $user = User::factory()->create();
    setPermissionsTeamId($this->company->id);
    Permission::findOrCreate('settings.access');
    Permission::findOrCreate('stock-movements.view');
    $user->givePermissionTo(['settings.access', 'stock-movements.view']);
    actingWithCompany($user, $this->company);

    $this->get(route('admin.stock-movements.index'))->assertForbidden();
});

it('seeder deja la Functionality stock-movements con permisos y URI de menú', function () {
    foreach (['viewAny', 'view', 'create', 'update', 'delete'] as $ability) {
        expect(Permission::query()->where('name', "stock-movements.{$ability}")->exists())->toBeTrue();
    }

    $functionality = Functionality::query()->where('slug', 'stock-movements')->firstOrFail();

    expect($functionality->module->slug)->toBe('settings')
        ->and(route('admin.stock-movements.index', absolute: false))->toBe('/admin/settings/stock-movements');
});

it('SA ve el ítem de tipos en Configuración y navega al Index', function () {
    $menu = app(MenuBuilder::class)->forUser($this->user);
    $config = collect($menu)->firstWhere('slug', 'settings');
    $item = collect($config['functionalities'] ?? [])->firstWhere('slug', 'stock-movements');

    expect($item)->not->toBeNull()
        ->and($item['href'] ?? null)->toBe('/admin/settings/stock-movements');

    $this->get($item['href'])->assertOk();
});

it('StockMovementsSeeder siembra EM SM TA DI Active e idempotente', function () {
    $this->seed(StockMovementsSeeder::class);

    $rows = StockMovement::query()->whereIn('acronym', ['EM', 'SM', 'TA', 'DI'])->get()->keyBy('acronym');

    expect($rows)->toHaveCount(4)
        ->and($rows['EM']->sign)->toBe(StockMovementSign::Sum)
        ->and($rows['SM']->sign)->toBe(StockMovementSign::Subtract)
        ->and($rows['TA']->sign)->toBe(StockMovementSign::Transfer)
        ->and($rows['DI']->sign)->toBe(StockMovementSign::InternalReturn)
        ->and($rows->every(fn (StockMovement $row) => $row->status === StockMovementStatus::Active))->toBeTrue();

    $this->seed(StockMovementsSeeder::class);

    expect(StockMovement::query()->whereIn('acronym', ['EM', 'SM', 'TA', 'DI'])->count())->toBe(4);
});

it('lista los tipos sembrados tras la semilla', function () {
    $this->seed(StockMovementsSeeder::class);

    $acronyms = collect($this->getJson(route('admin.stock-movements.table', ['size' => 50]))
        ->assertOk()
        ->json('data'))
        ->pluck('acronym');

    expect($acronyms)->toContain('EM', 'SM', 'TA', 'DI');
});

it('crea tipo con acronym unique, signo válido y status Active', function () {
    $this->post(route('admin.stock-movements.store'), [
        'acronym' => 'aj',
        'name' => 'Ajuste',
        'sign' => 's',
    ])->assertRedirect();

    $movement = StockMovement::query()->where('acronym', 'AJ')->firstOrFail();

    expect($movement->name)->toBe('Ajuste')
        ->and($movement->sign)->toBe(StockMovementSign::Sum)
        ->and($movement->status)->toBe(StockMovementStatus::Active)
        ->and($movement->created_by)->toBe($this->user->id);

    $this->post(route('admin.stock-movements.store'), [
        'acronym' => 'AJ',
        'name' => 'Otro',
        'sign' => 's',
    ])->assertSessionHasErrors('acronym');

    $this->post(route('admin.stock-movements.store'), [
        'acronym' => 'TOOLONG99',
        'name' => 'Largo',
        'sign' => 's',
    ])->assertSessionHasErrors('acronym');

    $this->post(route('admin.stock-movements.store'), [
        'acronym' => 'ZZ',
        'name' => 'Inválido',
        'sign' => 'q',
    ])->assertSessionHasErrors('sign');
});

it('acronym de un tipo borrado puede reutilizarse', function () {
    $old = StockMovement::factory()->create(['acronym' => 'RU']);
    $old->delete();

    $this->post(route('admin.stock-movements.store'), [
        'acronym' => 'RU',
        'name' => 'Reutilizado',
        'sign' => 'r',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(StockMovement::query()->where('acronym', 'RU')->count())->toBe(1);
});

it('update cambia name y no toca acronym ni sign', function () {
    $movement = StockMovement::factory()->create([
        'acronym' => 'ED',
        'name' => 'Viejo',
        'sign' => StockMovementSign::Sum,
    ]);

    $this->put(route('admin.stock-movements.update', $movement), [
        'name' => 'Nuevo',
        'acronym' => 'ZZ',
        'sign' => 'r',
    ])->assertRedirect();

    $movement->refresh();

    expect($movement->name)->toBe('Nuevo')
        ->and($movement->acronym)->toBe('ED')
        ->and($movement->sign)->toBe(StockMovementSign::Sum);
});

it('toggle status alterna Active/Inactive', function () {
    $movement = StockMovement::factory()->create();

    $this->patchJson(route('admin.stock-movements.status', $movement))
        ->assertOk()
        ->assertJson(['status' => 'inactive']);

    $this->patchJson(route('admin.stock-movements.status', $movement), ['status' => 'active'])
        ->assertOk()
        ->assertJson(['status' => 'active']);
});

it('no permite borrar un tipo sembrado', function () {
    $this->seed(StockMovementsSeeder::class);
    $em = StockMovement::query()->where('acronym', 'EM')->firstOrFail();

    $this->delete(route('admin.stock-movements.destroy', $em))
        ->assertSessionHasErrors('stock_movement');

    expect(StockMovement::query()->whereKey($em->id)->exists())->toBeTrue();
});

it('no permite borrar un tipo usado en el kardex', function () {
    $movement = StockMovement::factory()->create(['acronym' => 'US']);
    $unit = Unit::factory()->create();
    app(SetDefaultUnit::class)->handle($unit);
    $product = Product::factory()->create([
        'company_id' => $this->company->id,
        'stock_management' => true,
    ]);
    $store = Store::factory()->create(['company_id' => $this->company->id]);

    app(RecordStock::class)->handle([
        'product_id' => $product->id,
        'store_id' => $store->id,
        'stock_movement_id' => $movement->id,
        'qty' => '1',
    ]);

    $this->delete(route('admin.stock-movements.destroy', $movement))
        ->assertSessionHasErrors('stock_movement');

    expect(StockMovement::query()->whereKey($movement->id)->exists())->toBeTrue()
        ->and($unit->is_default)->toBeTrue();
});

it('borra tipo no sembrado y no usado con soft delete', function () {
    $movement = StockMovement::factory()->create(['acronym' => 'DL']);

    $this->delete(route('admin.stock-movements.destroy', $movement))
        ->assertRedirect(route('admin.stock-movements.index'));

    expect(StockMovement::query()->whereKey($movement->id)->exists())->toBeFalse()
        ->and(StockMovement::withTrashed()->whereKey($movement->id)->exists())->toBeTrue();
});

it('schema de tipos tiene unique de acrónimo entre no borrados', function () {
    $unique = collect(Schema::getIndexes('stock_movements'))
        ->firstWhere('name', 'stock_movements_acronym_deleted_unique');

    expect($unique)->not->toBeNull()
        ->and($unique['unique'] ?? false)->toBeTrue()
        ->and($unique['columns'] ?? [])->toBe(['acronym', 'deleted_at']);
});

it('deleteJson de un tipo no sembrado y no usado responde 204 y soft delete', function () {
    $movement = StockMovement::factory()->create(['acronym' => 'DJ']);

    $this->deleteJson(route('admin.stock-movements.destroy', $movement))
        ->assertNoContent();

    expect(StockMovement::query()->whereKey($movement->id)->exists())->toBeFalse()
        ->and(StockMovement::withTrashed()->whereKey($movement->id)->exists())->toBeTrue();
});

it('tipos es catálogo global sin company_id y visible desde dos companies', function () {
    expect(Schema::hasColumn('stock_movements', 'company_id'))->toBeFalse();

    $movement = StockMovement::factory()->create(['acronym' => 'GL']);
    $otherCompany = Company::factory()->create();
    enableModuleForCompany($otherCompany, 'settings');

    $acronyms = fn () => collect($this->getJson(route('admin.stock-movements.table'))->assertOk()->json('data'))->pluck('acronym');

    expect($acronyms())->toContain('GL');

    actingWithCompany($this->user, $otherCompany);

    expect($acronyms())->toContain('GL')
        ->and(StockMovement::query()->whereKey($movement->id)->exists())->toBeTrue();
});

it('table sin sorts aplica Active-first y luego name', function () {
    StockMovement::factory()->create(['name' => 'Zzz Movesort Active', 'acronym' => 'ZA', 'status' => StockMovementStatus::Active]);
    StockMovement::factory()->inactive()->create(['name' => 'Aaa Movesort Inactive', 'acronym' => 'AI']);
    StockMovement::factory()->create(['name' => 'Mmm Movesort Active', 'acronym' => 'MA', 'status' => StockMovementStatus::Active]);

    $rows = collect($this->getJson(route('admin.stock-movements.table', [
        'size' => 200,
        'filter' => [['field' => 'search', 'type' => 'like', 'value' => 'Movesort']],
    ]))->assertOk()->json('data'));

    expect($rows->pluck('name')->all())->toBe([
        'Mmm Movesort Active',
        'Zzz Movesort Active',
        'Aaa Movesort Inactive',
    ]);
});
