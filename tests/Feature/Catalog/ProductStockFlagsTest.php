<?php

use App\Domains\Admin\Enums\UnitStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Functionality;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Enums\ProductStatus;
use App\Domains\Catalog\Enums\ProductType;
use App\Domains\Catalog\Models\Product;
use Database\Seeders\AdminCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/CatalogTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

it('persiste stock_management y batch_management en false por defecto', function () {
    expect(Schema::hasColumn('products', 'stock_management'))->toBeTrue()
        ->and(Schema::hasColumn('products', 'batch_management'))->toBeTrue();

    $company = Company::factory()->create();
    $product = Product::factory()->create(['company_id' => $company->id]);

    expect($product->stock_management)->toBeFalse()
        ->and($product->batch_management)->toBeFalse();
});

it('el alta physical y service deja ambos flags en false', function (string $type) {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $this->post(route('products.store'), [
        'name' => 'Alta '.$type,
        'type' => $type,
    ])->assertRedirect();

    $product = Product::query()->where('name', 'Alta '.$type)->firstOrFail();

    expect($product->type->value)->toBe($type)
        ->and($product->stock_management)->toBeFalse()
        ->and($product->batch_management)->toBeFalse();
})->with([
    'physical' => [ProductType::Physical->value],
    'service' => [ProductType::Service->value],
]);

it('Create no acepta flags como input de negocio', function () {
    actingCatalogueUser(Company::factory()->create());

    $this->from(route('products.create'))
        ->post(route('products.store'), [
            'name' => 'Con flags',
            'type' => ProductType::Physical->value,
            'stock_management' => true,
            'batch_management' => true,
        ])
        ->assertRedirect()
        ->assertSessionHasErrors(['stock_management', 'batch_management']);

    expect(Product::query()->where('name', 'Con flags')->exists())->toBeFalse();
});

it('el editor de catálogo persiste flags de un producto físico', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->physical()->create(['company_id' => $company->id]);

    $this->put(route('products.update', $product), [
        'name' => $product->name,
        'status' => ProductStatus::Inactive->value,
        'stock_management' => true,
        'batch_management' => true,
    ])->assertRedirect();

    $product->refresh();

    expect($product->stock_management)->toBeTrue()
        ->and($product->batch_management)->toBeTrue();

    $this->put(route('products.update', $product), [
        'name' => $product->name,
        'status' => ProductStatus::Inactive->value,
        'stock_management' => true,
        'batch_management' => false,
    ])->assertRedirect();

    expect($product->fresh()->batch_management)->toBeFalse()
        ->and($product->fresh()->stock_management)->toBeTrue();
});

it('sin stock persiste batch_management en false aunque el payload lo active', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->physical()->create([
        'company_id' => $company->id,
        'stock_management' => true,
        'batch_management' => true,
    ]);

    $this->put(route('products.update', $product), [
        'name' => $product->name,
        'status' => ProductStatus::Inactive->value,
        'stock_management' => false,
        'batch_management' => true,
    ])->assertRedirect();

    $product->refresh();

    expect($product->stock_management)->toBeFalse()
        ->and($product->batch_management)->toBeFalse();
});

it('un servicio permanece con ambos flags en false aunque el update los envíe', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->service()->create(['company_id' => $company->id]);

    $this->put(route('products.update', $product), [
        'name' => $product->name,
        'status' => ProductStatus::Inactive->value,
        'stock_management' => true,
        'batch_management' => true,
    ])->assertRedirect();

    $product->refresh();

    expect($product->stock_management)->toBeFalse()
        ->and($product->batch_management)->toBeFalse();
});

it('toggle, bulk-status, units y prices no tocan los flags', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->physical()->create([
        'company_id' => $company->id,
        'status' => ProductStatus::Inactive,
        'stock_management' => true,
        'batch_management' => true,
    ]);
    $unit = Unit::factory()->create(['name' => 'Unidad', 'symbol' => 'ud', 'status' => UnitStatus::Active]);

    $this->patchJson(route('products.status', $product), [
        'status' => ProductStatus::Active->value,
    ])->assertOk();

    $this->post(route('products.bulk-status'), [
        'ids' => [$product->id],
        'status' => ProductStatus::Inactive->value,
    ])->assertRedirect();

    $this->put(route('products.units.sync', $product), [
        'unit_ids' => [$unit->id],
        'default_unit_id' => $unit->id,
        'base_unit_id' => $unit->id,
        'factors' => [],
        'moq' => '1',
        'sale_increment' => '1',
    ])->assertRedirect();

    $this->put(route('products.prices.sync', $product), [
        'reference_cost' => '1',
        'base_sale_price' => '2',
    ])->assertRedirect();

    $product->refresh();

    expect($product->stock_management)->toBeTrue()
        ->and($product->batch_management)->toBeTrue();
});

it('Edit incluye ambos flags y el PUT vive en /admin/products/{product}', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->physical()->create([
        'company_id' => $company->id,
        'stock_management' => true,
        'batch_management' => false,
    ]);

    expect(route('products.update', $product, absolute: false))->toBe('/admin/products/'.$product->id);

    $this->get(route('products.edit', $product))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Catalog/Products/Edit')
            ->where('product.type', 'physical')
            ->where('product.stock_management', true)
            ->where('product.batch_management', false));
});

it('no actualiza flags de un producto de otra company', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();

    $foreign = Product::factory()->physical()->create([
        'company_id' => $companyB->id,
        'stock_management' => false,
        'batch_management' => false,
    ]);

    actingCatalogueUser($companyA);

    $this->put(route('products.update', $foreign), [
        'name' => 'Hacked',
        'status' => ProductStatus::Active->value,
        'stock_management' => true,
        'batch_management' => true,
    ])->assertNotFound();

    $foreign->refresh();

    expect($foreign->name)->not->toBe('Hacked')
        ->and($foreign->stock_management)->toBeFalse()
        ->and($foreign->batch_management)->toBeFalse();
});

it('responde 403 al guardar flags sin catalogue.update', function () {
    $company = Company::factory()->create();
    $product = Product::factory()->physical()->create(['company_id' => $company->id]);

    actingCatalogueUser($company, [
        'products.access',
        'catalogue.view',
        'catalogue.viewAny',
        'catalogue.create',
        'catalogue.delete',
    ]);

    $this->put(route('products.update', $product), [
        'name' => $product->name,
        'status' => ProductStatus::Inactive->value,
        'stock_management' => true,
        'batch_management' => true,
    ])->assertForbidden();

    $product->refresh();

    expect($product->stock_management)->toBeFalse()
        ->and($product->batch_management)->toBeFalse();
});

it('Create Inertia y ProductForm no ofrecen flags; Edit physical sí y service no', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $this->get(route('products.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Catalog/Products/Create'));

    $form = File::get(resource_path('js/Pages/Catalog/Products/components/ProductForm.tsx'));
    $createBlock = strstr($form, 'function EditFields', true);

    expect($createBlock)->not->toBeFalse()
        ->and($createBlock)->not->toContain('stock_management')
        ->and($createBlock)->not->toContain('batch_management')
        ->and($form)->toContain('fieldKey="stock_management"')
        ->and($form)->toContain('fieldKey="batch_management"')
        ->and($form)->toContain("initial?.type === 'physical'");

    $physical = Product::factory()->physical()->create(['company_id' => $company->id]);
    $service = Product::factory()->service()->create(['company_id' => $company->id]);

    $this->get(route('products.edit', $physical))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('product.type', 'physical')
            ->has('product.stock_management')
            ->has('product.batch_management'));

    $this->get(route('products.edit', $service))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('product.type', 'service')
            ->where('product.stock_management', false)
            ->where('product.batch_management', false));
});

it('Index y table no añaden columnas ni filtros de flags', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    Product::factory()->physical()->create([
        'company_id' => $company->id,
        'name' => 'Listado flags',
    ]);

    $index = File::get(resource_path('js/Pages/Catalog/Products/Index.tsx'));
    $tableRequest = File::get(app_path('Domains/Catalog/Http/Requests/ProductTableRequest.php'));

    expect($index)->not->toContain('stock_management')
        ->and($index)->not->toContain('batch_management')
        ->and($tableRequest)->not->toContain('stock_management')
        ->and($tableRequest)->not->toContain('batch_management');

    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Catalog/Products/Index'));

    $this->get(route('products.table'))
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Listado flags');
});

it('no introduce Functionality Batch, batch.create ni rutas de kardex o lotes', function () {
    $this->seed(AdminCatalogSeeder::class);

    expect(Functionality::query()->where('slug', 'batch')->exists())->toBeFalse()
        ->and(Permission::query()->where('name', 'batch.create')->exists())->toBeFalse()
        ->and(Route::has('products.update'))->toBeTrue()
        ->and(Route::has('products.batches'))->toBeFalse()
        ->and(Route::has('stocks.kardex'))->toBeFalse();

    $uris = collect(Route::getRoutes())->map(fn ($route) => $route->uri())->all();

    expect($uris)->not->toContain('admin/products/batches')
        ->and($uris)->not->toContain('admin/stocks/kardex');
});
