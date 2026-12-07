<?php

use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\NumberingPattern;
use App\Domains\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/CatalogTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

/** @return array<string, mixed> */
function productUpdatePayload(Product $product, array $overrides = []): array
{
    return array_merge([
        'name' => $product->name,
        'status' => $product->status->value,
    ], $overrides);
}

it('Create de producto no asigna ref ni patrón', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);
    NumberingPattern::factory()->for($company)->default()->create();

    $this->post('/admin/products', ['name' => 'Tornillo', 'type' => 'physical'])->assertRedirect();

    $product = Product::query()->where('name', 'Tornillo')->firstOrFail();

    expect($product->ref)->toBeNull()
        ->and($product->numbering_pattern_id)->toBeNull()
        ->and(DB::table('document_numbers')->count())->toBe(0);
});

it('Edit asigna ref vía el patrón Active elegido y persiste la FK', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $pattern = NumberingPattern::factory()->for($company)->create();
    $product = Product::factory()->create(['company_id' => $company->id]);

    $this->put("/admin/products/{$product->id}", productUpdatePayload($product, [
        'numbering_pattern_id' => $pattern->id,
    ]))->assertRedirect()->assertSessionHasNoErrors();

    $product->refresh();

    expect($product->ref)->toBe('ART-00001')
        ->and($product->numbering_pattern_id)->toBe($pattern->id);

    $second = Product::factory()->create(['company_id' => $company->id]);

    $this->put("/admin/products/{$second->id}", productUpdatePayload($second, [
        'numbering_pattern_id' => $pattern->id,
    ]))->assertSessionHasNoErrors();

    expect($second->fresh()->ref)->toBe('ART-00002');
});

it('con ref asignada ignora un nuevo patrón y no consume contador', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $pattern = NumberingPattern::factory()->for($company)->create();
    $other = NumberingPattern::factory()->for($company)
        ->withSegments([['type' => 'text', 'value' => 'X'], ['type' => 'digits', 'width' => 3]])
        ->create();
    $product = Product::factory()->create(['company_id' => $company->id]);

    $this->put("/admin/products/{$product->id}", productUpdatePayload($product, [
        'numbering_pattern_id' => $pattern->id,
    ]))->assertSessionHasNoErrors();

    $this->put("/admin/products/{$product->id}", productUpdatePayload($product, [
        'name' => 'Renombrado',
        'numbering_pattern_id' => $other->id,
    ]))->assertSessionHasNoErrors();

    $product->refresh();

    expect($product->ref)->toBe('ART-00001')
        ->and($product->numbering_pattern_id)->toBe($pattern->id)
        ->and($product->name)->toBe('Renombrado')
        ->and(DB::table('document_numbers')->where('pattern_id', $other->id)->exists())->toBeFalse();
});

it('ref no es editable directamente', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);
    $product = Product::factory()->create(['company_id' => $company->id]);

    $this->put("/admin/products/{$product->id}", productUpdatePayload($product, [
        'ref' => 'MANUAL-1',
    ]))->assertSessionHasErrors(['ref']);

    expect($product->fresh()->ref)->toBeNull();
});

it('manual_ref se guarda sin tocar ref ni el contador', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);
    $product = Product::factory()->create(['company_id' => $company->id]);

    $this->put("/admin/products/{$product->id}", productUpdatePayload($product, [
        'manual_ref' => 'PROV-778',
    ]))->assertSessionHasNoErrors();

    $product->refresh();

    expect($product->manual_ref)->toBe('PROV-778')
        ->and($product->ref)->toBeNull()
        ->and(DB::table('document_numbers')->count())->toBe(0);

    $this->get("/admin/products/{$product->id}/edit")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('product.manual_ref', 'PROV-778')
            ->where('product.ref', null));
});

it('rechaza patrones inactivos, de otra company o borrados', function (Closure $makePattern) {
    $company = Company::factory()->create();
    actingCatalogueUser($company);
    $product = Product::factory()->create(['company_id' => $company->id]);
    $pattern = $makePattern($company);

    $this->put("/admin/products/{$product->id}", productUpdatePayload($product, [
        'numbering_pattern_id' => $pattern->id,
    ]))->assertSessionHasErrors(['numbering_pattern_id']);

    expect($product->fresh()->ref)->toBeNull()
        ->and(DB::table('document_numbers')->count())->toBe(0);
})->with([
    'inactivo' => fn (Company $company) => NumberingPattern::factory()->for($company)->inactive()->create(),
    'otra company' => fn (Company $company) => NumberingPattern::factory()->create(),
    'borrado' => fn (Company $company) => tap(
        NumberingPattern::factory()->for($company)->create(),
        fn (NumberingPattern $pattern) => $pattern->delete(),
    ),
]);

it('si la ref emitida ya existe en la company rechaza y revierte el contador', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $pattern = NumberingPattern::factory()->for($company)->create();
    $holder = Product::factory()->create(['company_id' => $company->id]);
    $holder->forceFill(['ref' => 'ART-00001'])->save();
    $product = Product::factory()->create(['company_id' => $company->id]);

    $this->put("/admin/products/{$product->id}", productUpdatePayload($product, [
        'name' => 'No debe guardarse',
        'numbering_pattern_id' => $pattern->id,
    ]))->assertSessionHasErrors(['numbering_pattern_id']);

    expect($product->fresh()->ref)->toBeNull()
        ->and($product->fresh()->name)->not->toBe('No debe guardarse')
        ->and(DB::table('document_numbers')->where('pattern_id', $pattern->id)->exists())->toBeFalse();
});

it('borrar un producto con ref no reutiliza su número', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $pattern = NumberingPattern::factory()->for($company)->create();
    $first = Product::factory()->create(['company_id' => $company->id]);

    $this->put("/admin/products/{$first->id}", productUpdatePayload($first, [
        'numbering_pattern_id' => $pattern->id,
    ]))->assertSessionHasNoErrors();
    $this->delete("/admin/products/{$first->id}")->assertRedirect();

    $second = Product::factory()->create(['company_id' => $company->id]);
    $this->put("/admin/products/{$second->id}", productUpdatePayload($second, [
        'numbering_pattern_id' => $pattern->id,
    ]))->assertSessionHasNoErrors();

    expect($second->fresh()->ref)->toBe('ART-00002');
});

it('Edit ofrece patrones Active de producto solo mientras no hay ref', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $active = NumberingPattern::factory()->for($company)->create(['name' => 'Activo']);
    NumberingPattern::factory()->for($company)->inactive()->create();
    NumberingPattern::factory()->create();
    $product = Product::factory()->create(['company_id' => $company->id]);

    $this->get("/admin/products/{$product->id}/edit")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('pattern_options', 1)
            ->where('pattern_options.0.value', (string) $active->id)
            ->where('pattern_options.0.label', 'Activo (ART-00001)'));

    $product->forceFill(['ref' => 'ART-00009', 'numbering_pattern_id' => $active->id])->save();

    $this->get("/admin/products/{$product->id}/edit")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('pattern_options', 0)
            ->where('product.ref', 'ART-00009'));
});

it('aísla la asignación de ref entre companies (R-TEN-05)', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();

    $patternB = NumberingPattern::factory()->for($companyB)->create();
    $productB = Product::factory()->create(['company_id' => $companyB->id]);

    actingCatalogueUser($companyA);

    $this->put("/admin/products/{$productB->id}", productUpdatePayload($productB, [
        'numbering_pattern_id' => $patternB->id,
    ]))->assertNotFound();

    expect(Product::withoutGlobalScope('company')->find($productB->id)->ref)->toBeNull();
});
