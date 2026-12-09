<?php

use App\Domains\Admin\Actions\RealignMenuCatalog;
use App\Domains\Admin\Enums\FunctionalityStatus;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Functionality;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Services\MenuBuilder;
use App\Domains\Admin\Support\MenuCatalogCache;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
    MenuCatalogCache::forget();

    $this->company = Company::factory()->create();

    $this->user = User::factory()->create();
    Role::findOrCreate('Super Admin');
    $this->user->assignRole('Super Admin');
    actingWithCompany($this->user, $this->company);

    $this->module = Module::factory()->create([
        'name' => 'Ventas',
        'slug' => 'ventas',
        'level' => ModuleLevel::Basic,
        'status' => ModuleStatus::Active,
    ]);

    $this->alpha = Functionality::factory()->create([
        'module_id' => $this->module->id,
        'slug' => 'categories',
        'status' => FunctionalityStatus::Active,
        'sort' => 10,
    ]);
    $this->bravo = Functionality::factory()->create([
        'module_id' => $this->module->id,
        'slug' => 'families',
        'status' => FunctionalityStatus::Active,
        'sort' => 20,
    ]);
    $this->charlie = Functionality::factory()->create([
        'module_id' => $this->module->id,
        'slug' => 'tags',
        'status' => FunctionalityStatus::Active,
        'sort' => null,
    ]);
});

/** @return array<string, int|null> */
function reorderSortsBySlug(Module $module): array
{
    return Functionality::withTrashed()
        ->where('module_id', $module->id)
        ->orderBy('slug')
        ->pluck('sort', 'slug')
        ->all();
}

it('persiste el orden enviado como sort (i+1)*10 e ignora las eliminadas', function () {
    $trashed = Functionality::factory()->create([
        'module_id' => $this->module->id,
        'slug' => 'ventas-trashed',
        'sort' => 5,
    ]);
    $trashed->delete();

    $this->putJson(route('admin.modules.functionalities.reorder', $this->module), [
        'ordered_ids' => [$this->charlie->id, $this->alpha->id, $this->bravo->id],
    ])
        ->assertOk()
        ->assertExactJson(['ok' => true]);

    expect(reorderSortsBySlug($this->module))->toBe([
        'categories' => 20,
        'families' => 30,
        'tags' => 10,
        'ventas-trashed' => 5,
    ]);
});

it('responde 422 y no toca sort si la lista no es el conjunto exacto del módulo', function (array $orderedIds) {
    $before = reorderSortsBySlug($this->module);

    $this->putJson(
        route('admin.modules.functionalities.reorder', $this->module),
        ['ordered_ids' => $orderedIds],
    )->assertUnprocessable()->assertJsonValidationErrors('ordered_ids');

    expect(reorderSortsBySlug($this->module))->toBe($before);
})->with([
    'incompleta' => fn () => [$this->alpha->id, $this->bravo->id],
    'con id ajeno al módulo' => fn () => [
        $this->alpha->id,
        $this->bravo->id,
        $this->charlie->id,
        Functionality::factory()->create()->id,
    ],
    'ajena en lugar de propia' => fn () => [
        $this->alpha->id,
        $this->bravo->id,
        Functionality::factory()->create()->id,
    ],
    'con id eliminado' => function () {
        $trashed = Functionality::factory()->create(['module_id' => $this->module->id]);
        $trashed->delete();

        return [$this->alpha->id, $this->bravo->id, $this->charlie->id, $trashed->id];
    },
    'vacía' => fn () => [],
]);

it('responde 422 si la lista repite ids', function () {
    $this->putJson(route('admin.modules.functionalities.reorder', $this->module), [
        'ordered_ids' => [$this->alpha->id, $this->alpha->id, $this->charlie->id],
    ])->assertUnprocessable();

    expect($this->alpha->fresh()->sort)->toBe(10);
});

it('exige functionalities.update para reordenar', function () {
    $operator = User::factory()->create();
    actingWithCompany($operator, $this->company);
    setPermissionsTeamId($this->company->id);

    $payload = ['ordered_ids' => [$this->charlie->id, $this->bravo->id, $this->alpha->id]];

    $this->putJson(route('admin.modules.functionalities.reorder', $this->module), $payload)
        ->assertForbidden();
    expect($this->charlie->fresh()->sort)->toBeNull();

    Permission::findOrCreate('functionalities.update');
    $operator->givePermissionTo('functionalities.update');

    $this->putJson(route('admin.modules.functionalities.reorder', $this->module), $payload)
        ->assertOk();
    expect($this->charlie->fresh()->sort)->toBe(10);
});

it('Edit de Module expone las funcionalidades en orden de menú y el permiso de reordenar', function () {
    $this->get(route('admin.modules.edit', $this->module))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Modules/Edit')
            ->where('can.reorder_functionalities', true)
            ->where('functionalities.0.id', $this->alpha->id)
            ->where('functionalities.1.id', $this->bravo->id)
            ->where('functionalities.2.id', $this->charlie->id)
            ->has('functionalities', 3));
});

it('Edit de Module oculta el reordenado sin functionalities.update', function () {
    $editor = User::factory()->create();
    actingWithCompany($editor, $this->company);
    setPermissionsTeamId($this->company->id);
    Permission::findOrCreate('modules.update');
    $editor->givePermissionTo('modules.update');

    $this->get(route('admin.modules.edit', $this->module))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('can.reorder_functionalities', false));
});

it('tras reordenar, la cache de catálogo y el menú reflejan el nuevo orden', function () {
    enableModuleForCompany($this->company, 'ventas');

    $member = User::factory()->create();
    Permission::findOrCreate('ventas.access');
    foreach (['categories', 'families', 'tags'] as $slug) {
        Permission::findOrCreate("{$slug}.view");
    }
    $member->givePermissionTo(['ventas.access', 'categories.view', 'families.view', 'tags.view']);

    $cachedSlugs = fn (): array => collect(
        MenuCatalogCache::modules()->firstWhere('slug', 'ventas')['functionalities'] ?? [],
    )->pluck('slug')->all();

    expect($cachedSlugs())->toBe(['categories', 'families', 'tags']);

    $this->putJson(route('admin.modules.functionalities.reorder', $this->module), [
        'ordered_ids' => [$this->charlie->id, $this->bravo->id, $this->alpha->id],
    ])->assertOk();

    $expected = ['tags', 'families', 'categories'];
    expect($cachedSlugs())->toBe($expected);

    // Tras el request: restaurar tenant del test y team Spatie global (permisos del miembro).
    withCurrentCompany($this->company);
    setPermissionsTeamId(null);
    $menuModule = collect(app(MenuBuilder::class)->forUser($member->fresh()))->firstWhere('slug', 'ventas');
    expect($menuModule)->not->toBeNull()
        ->and(collect($menuModule['functionalities'])->pluck('slug')->all())->toBe($expected);
});

it('Realign conserva el sort asignado y solo rellena el NULL', function (string $slug, int $provisionedSort) {
    app(RealignMenuCatalog::class)->handle();

    $functionality = Functionality::query()->where('slug', $slug)->firstOrFail();
    $functionality->forceFill(['sort' => 999])->save();

    app(RealignMenuCatalog::class)->handle();
    expect($functionality->fresh()->sort)->toBe(999);

    $functionality->forceFill(['sort' => null])->save();

    app(RealignMenuCatalog::class)->handle();
    expect($functionality->fresh()->sort)->toBe($provisionedSort);
})->with([
    'settings' => ['exchange-rates', 70],
    'companies' => ['customers', 60],
    'rrhh' => ['employees', 20],
    'products' => ['tags', 40],
]);
