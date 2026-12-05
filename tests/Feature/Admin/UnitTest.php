<?php

use App\Domains\Admin\Actions\SetDefaultUnit;
use App\Domains\Admin\Enums\UnitStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Models\Unit;
use App\Models\User;
use Database\Seeders\AdminCatalogSeeder;
use Database\Seeders\UnitsSeeder;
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

it('Super Admin abre Index de unidades', function () {
    $active = Unit::factory()->create(['status' => UnitStatus::Active, 'name' => 'Caja Index Default']);
    app(SetDefaultUnit::class)->handle($active);
    Unit::factory()->inactive()->create(['name' => 'Inactiva Index']);

    $this->get(route('admin.units.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Units/Index')
            ->where('default_unit_id', $active->id)
            ->has('active_unit_options')
            ->where('can.set_default', true)
            ->where('active_unit_options', fn ($options) => collect($options)->contains('id', $active->id)
                && collect($options)->every(fn ($option) => Unit::query()->find($option['id'])?->status === UnitStatus::Active)));
});

it('Index unidades sin columna Estado y con Acciones toggle, Edit, Delete, CTA default y Star', function () {
    $source = (string) file_get_contents(resource_path('js/Pages/Admin/Units/Index.tsx'));

    expect($source)->not->toContain("field: 'status'")
        ->and($source)->toContain("kind: 'toggle'")
        ->and($source)->toContain('icon: Pencil')
        ->and($source)->toContain('persistKey="admin.units"')
        ->and($source)->toContain('unidad_por_defecto')
        ->and($source)->toContain('units-default-dialog')
        ->and($source)->toContain("field: 'is_default'")
        ->and($source)->toContain('defaultStarCell')
        ->and($source)->toContain('icon: Star');
});

it('Index GET no crea filas (sin import lateral)', function () {
    $before = Unit::withTrashed()->count();

    $this->get(route('admin.units.index'))->assertOk();
    $this->getJson(route('admin.units.table'))->assertOk();

    expect(Unit::withTrashed()->count())->toBe($before);
});

it('sin units.* las rutas de unidades responden 403', function () {
    $before = Unit::query()->count();
    $unit = Unit::factory()->create();

    actingWithCompany(User::factory()->create(), $this->company);

    $this->get(route('admin.units.index'))->assertForbidden();
    $this->getJson(route('admin.units.table'))->assertForbidden();
    $this->post(route('admin.units.store'), ['name' => 'Nueva'])->assertForbidden();
    $this->put(route('admin.units.update', $unit), ['name' => 'X'])->assertForbidden();
    $this->put(route('admin.units.default'), ['unit_id' => $unit->id])->assertForbidden();
    $this->patch(route('admin.units.status', $unit))->assertForbidden();
    $this->delete(route('admin.units.destroy', $unit))->assertForbidden();

    expect(Unit::query()->count())->toBe($before + 1);
});

it('set-default marca única Active y rechaza Inactive/vacío/sin update', function () {
    $first = Unit::factory()->create(['status' => UnitStatus::Active]);
    $second = Unit::factory()->create(['status' => UnitStatus::Active]);
    $inactive = Unit::factory()->inactive()->create();
    app(SetDefaultUnit::class)->handle($first);

    $this->put(route('admin.units.default'), ['unit_id' => $second->id])
        ->assertRedirect();

    expect($first->fresh()->is_default)->toBeFalse()
        ->and($second->fresh()->is_default)->toBeTrue()
        ->and(Unit::query()->where('is_default', true)->count())->toBe(1);

    $this->from(route('admin.units.index'))
        ->put(route('admin.units.default'), ['unit_id' => $inactive->id])
        ->assertRedirect()
        ->assertSessionHasErrors('unit_id');

    $this->from(route('admin.units.index'))
        ->put(route('admin.units.default'), [])
        ->assertRedirect()
        ->assertSessionHasErrors('unit_id');

    $user = User::factory()->create();
    setPermissionsTeamId($this->company->id);
    Permission::findOrCreate('settings.access');
    Permission::findOrCreate('units.view');
    $user->givePermissionTo(['settings.access', 'units.view']);
    actingWithCompany($user, $this->company);

    $this->put(route('admin.units.default'), ['unit_id' => $first->id])
        ->assertForbidden();

    expect($second->fresh()->is_default)->toBeTrue();
});

it('table de units incluye is_default', function () {
    $unit = Unit::factory()->create(['is_default' => true, 'name' => 'Default Table Unit']);

    $row = collect($this->getJson(route('admin.units.table'))->assertOk()->json('data'))
        ->firstWhere('id', $unit->id);

    expect($row)->not->toBeNull()
        ->and($row['is_default'])->toBeTrue();
});

it('usuario no SA con units.view no entra a settings AdminOnly', function () {
    $user = User::factory()->create();
    setPermissionsTeamId($this->company->id);
    Permission::findOrCreate('settings.access');
    Permission::findOrCreate('units.view');
    $user->givePermissionTo(['settings.access', 'units.view']);
    actingWithCompany($user, $this->company);

    $this->get(route('admin.units.index'))->assertForbidden();
});

it('seeder deja la Functionality units con permisos units.*', function () {
    foreach (['viewAny', 'view', 'create', 'update', 'delete'] as $ability) {
        expect(Permission::query()->where('name', "units.{$ability}")->exists())->toBeTrue();
    }
});

it('crea unidad con slug, status Active, name unique y symbol max 4', function () {
    $this->post(route('admin.units.store'), [
        'name' => 'Caja Narnia',
        'symbol' => 'CJ',
    ])->assertRedirect();

    $unit = Unit::query()->where('name', 'Caja Narnia')->firstOrFail();

    expect($unit->slug)->toBe('caja-narnia')
        ->and($unit->status)->toBe(UnitStatus::Active)
        ->and($unit->symbol)->toBe('CJ');

    $this->post(route('admin.units.store'), ['name' => 'Caja Narnia'])
        ->assertSessionHasErrors('name');

    $this->post(route('admin.units.store'), ['name' => 'Larga', 'symbol' => 'ABCDE'])
        ->assertSessionHasErrors('symbol');

    $this->post(route('admin.units.store'), ['symbol' => 'X'])
        ->assertSessionHasErrors('name');
});

it('name de una unidad borrada puede reutilizarse', function () {
    $old = Unit::factory()->create(['name' => 'Reutilizable']);
    $old->delete();

    $this->post(route('admin.units.store'), ['name' => 'Reutilizable'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Unit::query()->where('name', 'Reutilizable')->count())->toBe(1);
});

it('update cambia name, slug y symbol', function () {
    $unit = Unit::factory()->create([
        'name' => 'Unidad Vieja',
        'slug' => 'unidad-vieja',
        'symbol' => 'UV',
    ]);

    $this->put(route('admin.units.update', $unit), [
        'name' => 'Unidad Nueva',
        'symbol' => 'UN',
    ])->assertRedirect();

    $unit->refresh();

    expect($unit->name)->toBe('Unidad Nueva')
        ->and($unit->slug)->toBe('unidad-nueva')
        ->and($unit->symbol)->toBe('UN');

    $this->put(route('admin.units.update', $unit), ['name' => ''])
        ->assertSessionHasErrors('name');
});

it('toggle status alterna Active/Inactive', function () {
    $unit = Unit::factory()->create();

    $this->patchJson(route('admin.units.status', $unit))
        ->assertOk()
        ->assertJson(['status' => 'inactive']);

    $this->patchJson(route('admin.units.status', $unit), ['status' => 'active'])
        ->assertOk()
        ->assertJson(['status' => 'active']);

    expect($unit->refresh()->status)->toBe(UnitStatus::Active);
});

it('no permite borrar la unidad default', function () {
    $unit = Unit::factory()->create(['status' => UnitStatus::Active]);
    app(SetDefaultUnit::class)->handle($unit);

    $this->delete(route('admin.units.destroy', $unit))
        ->assertSessionHasErrors('unit');

    expect(Unit::query()->whereKey($unit->id)->exists())->toBeTrue()
        ->and($unit->fresh()->is_default)->toBeTrue();
});

it('borra unidad no-default con soft delete', function () {
    $unit = Unit::factory()->create(['is_default' => false]);

    $this->delete(route('admin.units.destroy', $unit))
        ->assertRedirect(route('admin.units.index'));

    expect(Unit::query()->whereKey($unit->id)->exists())->toBeFalse()
        ->and(Unit::withTrashed()->whereKey($unit->id)->exists())->toBeTrue();
});

it('table sin sorts aplica Active-first y luego name', function () {
    Unit::factory()->create(['name' => 'Zzz Unitsort Active', 'status' => UnitStatus::Active]);
    Unit::factory()->inactive()->create(['name' => 'Aaa Unitsort Inactive']);
    Unit::factory()->create(['name' => 'Mmm Unitsort Active', 'status' => UnitStatus::Active]);

    $rows = collect($this->getJson(route('admin.units.table', [
        'size' => 200,
        'filter' => [['field' => 'search', 'type' => 'like', 'value' => 'Unitsort']],
    ]))->assertOk()->json('data'));

    expect($rows->pluck('name')->all())->toBe([
        'Mmm Unitsort Active',
        'Zzz Unitsort Active',
        'Aaa Unitsort Inactive',
    ]);
});

it('table con sort por name no prefija Active-first', function () {
    Unit::factory()->create(['name' => 'Zzz Unitsort Active', 'status' => UnitStatus::Active]);
    Unit::factory()->inactive()->create(['name' => 'Aaa Unitsort Inactive']);

    $rows = collect($this->getJson(route('admin.units.table', [
        'size' => 200,
        'filter' => [['field' => 'search', 'type' => 'like', 'value' => 'Unitsort']],
        'sort' => [['field' => 'name', 'dir' => 'asc']],
    ]))->assertOk()->json('data'));

    expect($rows->pluck('name')->all())->toBe([
        'Aaa Unitsort Inactive',
        'Zzz Unitsort Active',
    ]);
});

it('unidades es catálogo global sin company_id y visible desde dos companies', function () {
    expect(Schema::hasColumn('units', 'company_id'))->toBeFalse();

    $unit = Unit::factory()->create(['name' => 'Atlantis Unit']);
    $otherCompany = Company::factory()->create();
    enableModuleForCompany($otherCompany, 'settings');

    $names = fn () => collect($this->getJson(route('admin.units.table'))->assertOk()->json('data'))->pluck('name');

    expect($names())->toContain('Atlantis Unit');

    actingWithCompany($this->user, $otherCompany);

    expect($names())->toContain('Atlantis Unit')
        ->and(Unit::query()->whereKey($unit->id)->exists())->toBeTrue();
});

it('UnitsSeeder no falla y, si hay JSON v1, preserva ids y status', function () {
    $this->seed(UnitsSeeder::class);

    $path = database_path('data/units/units.json');

    if (! is_file($path)) {
        expect(Unit::withTrashed()->count())->toBe(0);

        return;
    }

    /** @var list<array<string, mixed>> $rows */
    $rows = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

    expect(Unit::withTrashed()->count())->toBe(count($rows))
        ->and(Unit::query()->whereKey(1)->value('name'))->toBe('Unidad')
        ->and(Unit::query()->whereKey(1)->first()?->status)->toBe(UnitStatus::Active)
        ->and(Unit::query()->where('status', UnitStatus::Active)->count())->toBe(30);

    $this->seed(UnitsSeeder::class);

    expect(Unit::withTrashed()->count())->toBe(count($rows));
});
