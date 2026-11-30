<?php

use App\Domains\Admin\Actions\SetDefaultUnit;
use App\Domains\Admin\Enums\UnitStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/CatalogTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

it('persiste moq y sale_increment en sync de unidades', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->create(['company_id' => $company->id]);
    $unit = Unit::factory()->create(['status' => UnitStatus::Active]);

    $this->put(route('products.units.sync', $product), [
        'unit_ids' => [$unit->id],
        'default_unit_id' => $unit->id,
        'base_unit_id' => $unit->id,
        'factors' => [],
        'moq' => '2.50',
        'sale_increment' => '0.50',
    ])->assertRedirect();

    $product->refresh();

    expect((string) $product->moq)->toBe('2.50')
        ->and((string) $product->sale_increment)->toBe('0.50');
});

it('rechaza moq o sale_increment ≤0', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->create(['company_id' => $company->id]);
    $unit = Unit::factory()->create(['status' => UnitStatus::Active]);

    $this->from(route('products.edit', $product))
        ->put(route('products.units.sync', $product), [
            'unit_ids' => [$unit->id],
            'default_unit_id' => $unit->id,
            'base_unit_id' => $unit->id,
            'factors' => [],
            'moq' => '0',
            'sale_increment' => '1',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('moq');

    $this->from(route('products.edit', $product))
        ->put(route('products.units.sync', $product), [
            'unit_ids' => [$unit->id],
            'default_unit_id' => $unit->id,
            'base_unit_id' => $unit->id,
            'factors' => [],
            'moq' => '1',
            'sale_increment' => '-1',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('sale_increment');
});

it('Edit expone moq, sale_increment y resolved_sale_unit', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $global = Unit::factory()->create([
        'name' => 'Caja',
        'slug' => 'caja-test',
        'symbol' => 'Cj',
        'status' => UnitStatus::Active,
    ]);
    app(SetDefaultUnit::class)->handle($global);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'moq' => '3.00',
        'sale_increment' => '1.50',
    ]);

    $this->get(route('products.edit', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Products/Edit')
            ->where('moq', '3.00')
            ->where('sale_increment', '1.50')
            ->where('resolved_sale_unit.id', $global->id)
            ->where('resolved_sale_unit.symbol', 'Cj')
            ->where('global_default_unit.id', $global->id));

    $panel = (string) file_get_contents(resource_path('js/Pages/Catalog/Products/components/ProductUnitsPanel.tsx'));

    expect($panel)->toContain('product-units-quantities')
        ->and($panel)->toContain('producto_moq')
        ->and($panel)->toContain('producto_sale_increment')
        ->and($panel)->toContain('gestionar_unidades_producto')
        ->and($panel)->toContain('product-units-manage-apply')
        ->and($panel)->toContain('globalDefaultUnit')
        ->and($panel)->not->toContain('product-units-quantities-placeholder')
        ->and($panel)->not->toContain('unidades_cantidades_proximamente')
        ->and($panel)->not->toContain('max-h-80');
});

it('factory Product defaults moq y sale_increment a 1.00', function () {
    $product = Product::factory()->create();

    expect((string) $product->moq)->toBe('1.00')
        ->and((string) $product->sale_increment)->toBe('1.00');
});
