<?php

use App\Domains\Admin\Actions\SetDefaultUnit;
use App\Domains\Admin\Enums\UnitStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/CatalogTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

it('expone ruta products.units.sync', function () {
    expect(Route::has('products.units.sync'))->toBeTrue();
});

it('sincroniza base=preferida y base≠preferida con coef', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->create(['company_id' => $company->id]);
    $kg = Unit::factory()->create(['name' => 'Kilogramo', 'symbol' => 'kg', 'status' => UnitStatus::Active]);
    $saco = Unit::factory()->create(['name' => 'Saco', 'symbol' => 'sc', 'status' => UnitStatus::Active]);

    $this->put(route('products.units.sync', $product), [
        'unit_ids' => [$kg->id, $saco->id],
        'default_unit_id' => $kg->id,
        'base_unit_id' => $kg->id,
        'factors' => [(string) $saco->id => '25'],
        'moq' => '1',
        'sale_increment' => '1',
    ])->assertRedirect();

    $product->refresh()->load('units');

    expect($product->units)->toHaveCount(2)
        ->and($product->preferredUnit()?->id)->toBe($kg->id)
        ->and($product->baseUnit()?->id)->toBe($kg->id)
        ->and((float) $product->units->firstWhere('id', $kg->id)?->pivot->factor_to_base)->toBe(1.0)
        ->and((float) $product->units->firstWhere('id', $saco->id)?->pivot->factor_to_base)->toBe(25.0);

    $this->put(route('products.units.sync', $product), [
        'unit_ids' => [$kg->id, $saco->id],
        'default_unit_id' => $saco->id,
        'base_unit_id' => $kg->id,
        'factors' => [(string) $saco->id => '25'],
        'moq' => '1',
        'sale_increment' => '1',
    ])->assertRedirect();

    $product->refresh()->load('units');

    expect($product->preferredUnit()?->id)->toBe($saco->id)
        ->and($product->baseUnit()?->id)->toBe($kg->id)
        ->and($product->units->where('pivot.is_base', true))->toHaveCount(1)
        ->and($product->units->where('pivot.is_default', true))->toHaveCount(1);
});

it('sync vacío limpia unidades', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->create(['company_id' => $company->id]);
    $unit = Unit::factory()->create(['status' => UnitStatus::Active]);
    $product->units()->attach($unit->id, [
        'is_default' => true,
        'is_base' => true,
        'factor_to_base' => 1,
    ]);

    $this->put(route('products.units.sync', $product), [
        'unit_ids' => [],
        'default_unit_id' => null,
        'base_unit_id' => null,
        'factors' => [],
        'moq' => '1',
        'sale_increment' => '1',
    ])->assertRedirect();

    expect($product->fresh()->units()->count())->toBe(0)
        ->and($product->fresh()->preferredUnit())->toBeNull()
        ->and($product->fresh()->baseUnit())->toBeNull();
});

it('rechaza sin base, coef ≤0 y preferida/base fuera del set', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->create(['company_id' => $company->id]);
    $a = Unit::factory()->create(['status' => UnitStatus::Active]);
    $b = Unit::factory()->create(['status' => UnitStatus::Active]);

    $this->from(route('products.edit', $product))
        ->put(route('products.units.sync', $product), [
            'unit_ids' => [$a->id],
            'default_unit_id' => $a->id,
            'base_unit_id' => null,
            'factors' => [],
            'moq' => '1',
            'sale_increment' => '1',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('base_unit_id');

    $this->from(route('products.edit', $product))
        ->put(route('products.units.sync', $product), [
            'unit_ids' => [$a->id, $b->id],
            'default_unit_id' => $a->id,
            'base_unit_id' => $a->id,
            'factors' => [(string) $b->id => '0'],
            'moq' => '1',
            'sale_increment' => '1',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('factors.'.$b->id);

    $this->from(route('products.edit', $product))
        ->put(route('products.units.sync', $product), [
            'unit_ids' => [$a->id],
            'default_unit_id' => $b->id,
            'base_unit_id' => $a->id,
            'factors' => [],
            'moq' => '1',
            'sale_increment' => '1',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('default_unit_id');

    $this->from(route('products.edit', $product))
        ->put(route('products.units.sync', $product), [
            'unit_ids' => [$a->id],
            'default_unit_id' => $a->id,
            'base_unit_id' => $b->id,
            'factors' => [],
            'moq' => '1',
            'sale_increment' => '1',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('base_unit_id');
});

it('rechaza nueva Inactive y permite Inactive ya vinculada', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->create(['company_id' => $company->id]);
    $active = Unit::factory()->create(['status' => UnitStatus::Active]);
    $inactive = Unit::factory()->inactive()->create();

    $this->from(route('products.edit', $product))
        ->put(route('products.units.sync', $product), [
            'unit_ids' => [$inactive->id],
            'default_unit_id' => $inactive->id,
            'base_unit_id' => $inactive->id,
            'factors' => [],
            'moq' => '1',
            'sale_increment' => '1',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('unit_ids');

    $product->units()->attach($inactive->id, [
        'is_default' => true,
        'is_base' => true,
        'factor_to_base' => 1,
    ]);

    $this->put(route('products.units.sync', $product), [
        'unit_ids' => [$inactive->id, $active->id],
        'default_unit_id' => $active->id,
        'base_unit_id' => $inactive->id,
        'factors' => [(string) $active->id => '2'],
        'moq' => '1',
        'sale_increment' => '1',
    ])->assertRedirect();

    expect($product->fresh()->units()->pluck('units.id')->sort()->values()->all())
        ->toBe(collect([$inactive->id, $active->id])->sort()->values()->all());
});

it('Edit expone props UoM y panel dos columnas', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->create(['company_id' => $company->id]);
    $unit = Unit::factory()->create(['status' => UnitStatus::Active]);
    $product->units()->attach($unit->id, [
        'is_default' => true,
        'is_base' => true,
        'factor_to_base' => 1,
    ]);

    $this->get(route('products.edit', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Products/Edit')
            ->has('units', 1)
            ->has('unit_options')
            ->has('global_default_unit')
            ->where('default_unit_id', $unit->id)
            ->where('base_unit_id', $unit->id)
            ->where('units.0.is_base', true)
            ->where('can.manage_units', true));

    $panel = (string) file_get_contents(resource_path('js/Pages/Catalog/Products/components/ProductUnitsPanel.tsx'));

    expect($panel)->toContain('base_unit_id')
        ->and($panel)->toContain('factors')
        ->and($panel)->toContain('md:grid-cols-2')
        ->and($panel)->toContain('product-units-master')
        ->and($panel)->toContain('product-units-quantities')
        ->and($panel)->toContain('producto_moq')
        ->and($panel)->toContain('product-units-manage-cta')
        ->and($panel)->toContain('product-units-manage-dialog')
        ->and($panel)->toContain('product-units-empty-state')
        ->and($panel)->toContain('product-units-adopted-list')
        ->and($panel)->toContain('globalDefaultUnit')
        ->and($panel)->toContain('emptyFallbackUnit')
        ->and($panel)->not->toContain('product-units-quantities-placeholder')
        ->and($panel)->not->toContain('max-h-80');
});

it('Edit expone global_default_unit distinto de preferida cuando aplica', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $global = Unit::factory()->create([
        'name' => 'Unidad sistema',
        'slug' => 'unidad-sistema-ux',
        'symbol' => 'Uds',
        'status' => UnitStatus::Active,
    ]);
    app(SetDefaultUnit::class)->handle($global);

    $preferred = Unit::factory()->create([
        'name' => 'Saco',
        'slug' => 'saco-ux',
        'symbol' => 'Sc',
        'status' => UnitStatus::Active,
    ]);

    $product = Product::factory()->create(['company_id' => $company->id]);
    $product->units()->attach($preferred->id, [
        'is_default' => true,
        'is_base' => true,
        'factor_to_base' => 1,
    ]);

    $this->get(route('products.edit', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Products/Edit')
            ->where('resolved_sale_unit.id', $preferred->id)
            ->where('global_default_unit.id', $global->id)
            ->where('global_default_unit.symbol', 'Uds'));
});

it('R-TEN-05 y 403 sin update en sync de unidades', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();

    $own = Product::factory()->create(['company_id' => $companyA->id]);
    $foreign = Product::factory()->create(['company_id' => $companyB->id]);
    $unit = Unit::factory()->create(['status' => UnitStatus::Active]);

    actingCatalogueUser($companyA);

    $this->put(route('products.units.sync', $foreign), [
        'unit_ids' => [$unit->id],
        'default_unit_id' => $unit->id,
        'base_unit_id' => $unit->id,
        'factors' => [],
        'moq' => '1',
        'sale_increment' => '1',
    ])->assertNotFound();

    expect($foreign->fresh()->units()->count())->toBe(0);

    actingCatalogueUser($companyA, [
        'products.access',
        'catalogue.view',
        'catalogue.viewAny',
    ]);

    $this->put(route('products.units.sync', $own), [
        'unit_ids' => [$unit->id],
        'default_unit_id' => $unit->id,
        'base_unit_id' => $unit->id,
        'factors' => [],
        'moq' => '1',
        'sale_increment' => '1',
    ])->assertForbidden();

    expect($own->fresh()->units()->count())->toBe(0);
});
