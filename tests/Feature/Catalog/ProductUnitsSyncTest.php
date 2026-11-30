<?php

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

it('sincroniza unidades con preferida única', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->create(['company_id' => $company->id]);
    $kg = Unit::factory()->create(['name' => 'Kilogramo', 'symbol' => 'kg', 'status' => UnitStatus::Active]);
    $ud = Unit::factory()->create(['name' => 'Unidad', 'symbol' => 'ud', 'status' => UnitStatus::Active]);

    $this->put(route('products.units.sync', $product), [
        'unit_ids' => [$kg->id, $ud->id],
        'default_unit_id' => $kg->id,
    ])->assertRedirect();

    $product->refresh()->load('units');

    expect($product->units)->toHaveCount(2)
        ->and($product->preferredUnit()?->id)->toBe($kg->id)
        ->and($product->units->where('pivot.is_default', true))->toHaveCount(1);
});

it('sync vacío limpia unidades', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->create(['company_id' => $company->id]);
    $unit = Unit::factory()->create(['status' => UnitStatus::Active]);
    $product->units()->attach($unit->id, ['is_default' => true]);

    $this->put(route('products.units.sync', $product), [
        'unit_ids' => [],
        'default_unit_id' => null,
    ])->assertRedirect();

    expect($product->fresh()->units()->count())->toBe(0)
        ->and($product->fresh()->preferredUnit())->toBeNull();
});

it('rechaza preferida fuera del set y sin preferida con adoptadas', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->create(['company_id' => $company->id]);
    $a = Unit::factory()->create(['status' => UnitStatus::Active]);
    $b = Unit::factory()->create(['status' => UnitStatus::Active]);

    $this->from(route('products.edit', $product))
        ->put(route('products.units.sync', $product), [
            'unit_ids' => [$a->id],
            'default_unit_id' => $b->id,
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('default_unit_id');

    $this->from(route('products.edit', $product))
        ->put(route('products.units.sync', $product), [
            'unit_ids' => [$a->id],
            'default_unit_id' => null,
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('default_unit_id');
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
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('unit_ids');

    $product->units()->attach($inactive->id, ['is_default' => true]);

    $this->put(route('products.units.sync', $product), [
        'unit_ids' => [$inactive->id, $active->id],
        'default_unit_id' => $active->id,
    ])->assertRedirect();

    expect($product->fresh()->units()->pluck('units.id')->sort()->values()->all())
        ->toBe(collect([$inactive->id, $active->id])->sort()->values()->all());
});

it('Edit expone props de unidades y tab en source', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->create(['company_id' => $company->id]);
    $unit = Unit::factory()->create(['status' => UnitStatus::Active]);
    $product->units()->attach($unit->id, ['is_default' => true]);

    $this->get(route('products.edit', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Products/Edit')
            ->has('units', 1)
            ->has('unit_options')
            ->where('default_unit_id', $unit->id)
            ->where('can.manage_units', true));

    $edit = (string) file_get_contents(resource_path('js/Pages/Catalog/Products/Edit.tsx'));
    $panel = (string) file_get_contents(resource_path('js/Pages/Catalog/Products/components/ProductUnitsPanel.tsx'));

    expect($edit)->toContain('ProductUnitsPanel')
        ->and($edit)->toContain("id: 'unidades'")
        ->and($panel)->toContain('unit_ids')
        ->and($panel)->toContain('default_unit_id')
        ->and($panel)->toContain('FormActions');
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
    ])->assertForbidden();

    expect($own->fresh()->units()->count())->toBe(0);
});
