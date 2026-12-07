<?php

use App\Domains\Admin\Enums\NumberingPatternStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\NumberingPattern;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/CatalogTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

it('CRUD de patrones: alta product con segmentos, edit de meta, soft delete y auditoría', function () {
    $company = Company::factory()->create();
    $user = actingProductPatternsUser($company);

    $this->post('/admin/products/patterns', [
        'name' => 'Artículos ART',
        'status' => 'active',
        'segments' => [
            ['type' => 'text', 'value' => 'ART-'],
            ['type' => 'year'],
            ['type' => 'digits', 'width' => 5],
        ],
    ])->assertRedirect();

    $pattern = NumberingPattern::query()->where('name', 'Artículos ART')->firstOrFail();

    expect($pattern->company_id)->toBe($company->id)
        ->and($pattern->doc_type->value)->toBe('product')
        ->and($pattern->slug)->toBe('articulos-art')
        ->and($pattern->status)->toBe(NumberingPatternStatus::Active)
        ->and($pattern->yearly_reset)->toBeFalse()
        ->and($pattern->segments)->toBe([
            ['type' => 'text', 'value' => 'ART-'],
            ['type' => 'year'],
            ['type' => 'digits', 'width' => 5],
        ])
        ->and($pattern->created_by)->toBe($user->id);

    $this->get('/admin/products/patterns/table')
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.name', 'Artículos ART')
        ->assertJsonPath('data.0.preview', 'ART-'.now()->format('Y').'00001');

    $this->get("/admin/products/patterns/{$pattern->id}/edit")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Catalog/ProductPatterns/Edit')
            ->where('pattern.slug', 'articulos-art')
            ->where('pattern.segments.2.width', 5));

    $this->put("/admin/products/patterns/{$pattern->id}", [
        'name' => 'Artículos',
        'status' => 'inactive',
        'is_default' => true,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $pattern->refresh();

    expect($pattern->name)->toBe('Artículos')
        ->and($pattern->status)->toBe(NumberingPatternStatus::Inactive)
        ->and($pattern->is_default)->toBeTrue()
        ->and($pattern->slug)->toBe('articulos-art');

    $this->delete("/admin/products/patterns/{$pattern->id}")
        ->assertRedirect('/admin/products/patterns');

    expect(NumberingPattern::query()->whereKey($pattern->id)->exists())->toBeFalse()
        ->and(NumberingPattern::withTrashed()->whereKey($pattern->id)->exists())->toBeTrue();
});

it('Index y Create renderizan las páginas Inertia de patrones', function () {
    actingProductPatternsUser(Company::factory()->create());

    $this->get('/admin/products/patterns')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Catalog/ProductPatterns/Index'));

    $this->get('/admin/products/patterns/create')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Catalog/ProductPatterns/Create')
            ->where('limits.max_segments', 8));
});

it('acepta un patrón solo de dígitos', function () {
    actingProductPatternsUser(Company::factory()->create());

    $this->post('/admin/products/patterns', [
        'name' => 'Solo números',
        'segments' => [['type' => 'digits', 'width' => 5]],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $pattern = NumberingPattern::query()->where('name', 'Solo números')->firstOrFail();

    expect($pattern->status)->toBe(NumberingPatternStatus::Inactive)
        ->and($pattern->segments)->toBe([['type' => 'digits', 'width' => 5]]);
});

it('rechaza segmentos inválidos', function (array $segments, string $errorKey) {
    actingProductPatternsUser(Company::factory()->create());

    $this->from('/admin/products/patterns/create')
        ->post('/admin/products/patterns', ['name' => 'Inválido', 'segments' => $segments])
        ->assertRedirect('/admin/products/patterns/create')
        ->assertSessionHasErrors([$errorKey]);

    expect(NumberingPattern::query()->count())->toBe(0);
})->with([
    'sin dígitos' => [[['type' => 'text', 'value' => 'ART-'], ['type' => 'year']], 'segments'],
    'vacío' => [[], 'segments'],
    'dígitos de ancho 0' => [[['type' => 'digits', 'width' => 0]], 'segments.0.width'],
    'texto vacío' => [[['type' => 'text', 'value' => ''], ['type' => 'digits', 'width' => 3]], 'segments.0.value'],
    'tipo desconocido' => [[['type' => 'serie'], ['type' => 'digits', 'width' => 3]], 'segments.0.type'],
]);

it('los segmentos son inmutables en update', function () {
    $company = Company::factory()->create();
    actingProductPatternsUser($company);

    $pattern = NumberingPattern::factory()->for($company)->create();
    $original = $pattern->segments;

    $this->put("/admin/products/patterns/{$pattern->id}", [
        'name' => 'Otro',
        'status' => 'active',
        'segments' => [['type' => 'digits', 'width' => 2]],
    ])->assertRedirect()->assertSessionHasErrors(['segments']);

    expect($pattern->fresh()->segments)->toBe($original)
        ->and($pattern->fresh()->name)->not->toBe('Otro');
});

it('marcar un patrón como default desmarca el anterior de la company', function () {
    $company = Company::factory()->create();
    actingProductPatternsUser($company);

    $previous = NumberingPattern::factory()->for($company)->default()->create();
    $other = NumberingPattern::factory()->default()->create();
    $pattern = NumberingPattern::factory()->for($company)->create();

    $this->put("/admin/products/patterns/{$pattern->id}", [
        'name' => $pattern->name,
        'status' => 'active',
        'is_default' => true,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($pattern->fresh()->is_default)->toBeTrue()
        ->and($previous->fresh()->is_default)->toBeFalse()
        ->and(NumberingPattern::withoutGlobalScope('company')->find($other->id)->is_default)->toBeTrue();
});

it('el listado solo muestra doc_type product', function () {
    $company = Company::factory()->create();
    actingProductPatternsUser($company);

    $product = NumberingPattern::factory()->for($company)->create(['name' => 'Producto']);
    $invoice = NumberingPattern::factory()->for($company)->create(['name' => 'Factura']);
    DB::table('numbering_patterns')->where('id', $invoice->id)->update(['doc_type' => 'invoice']);

    $this->get('/admin/products/patterns/table')
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $product->id);

    $this->get("/admin/products/patterns/{$invoice->id}/edit")->assertNotFound();
    $this->delete("/admin/products/patterns/{$invoice->id}")->assertNotFound();
});

it('aísla patrones entre companies (R-TEN-05)', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();

    $patternA = NumberingPattern::factory()->for($companyA)->create(['name' => 'Patrón A']);
    $patternB = NumberingPattern::factory()->for($companyB)->create(['name' => 'Patrón B']);

    actingProductPatternsUser($companyA);

    expect(NumberingPattern::query()->pluck('id')->all())
        ->toContain($patternA->id)
        ->not->toContain($patternB->id);

    $this->get('/admin/products/patterns/table')
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.name', 'Patrón A');

    $this->get("/admin/products/patterns/{$patternB->id}/edit")->assertNotFound();
    $this->put("/admin/products/patterns/{$patternB->id}", [
        'name' => 'Hacked',
        'status' => 'active',
    ])->assertNotFound();
    $this->delete("/admin/products/patterns/{$patternB->id}")->assertNotFound();

    expect(NumberingPattern::withoutGlobalScope('company')->find($patternB->id)->name)->toBe('Patrón B');
});

it('responde 403 sin permisos de product-patterns', function () {
    $company = Company::factory()->create();
    $pattern = NumberingPattern::factory()->for($company)->create();

    actingProductPatternsUser($company, ['products.access', 'catalogue.view', 'catalogue.update']);

    $this->get('/admin/products/patterns')->assertForbidden();
    $this->get('/admin/products/patterns/table')->assertForbidden();
    $this->get('/admin/products/patterns/create')->assertForbidden();
    $this->post('/admin/products/patterns', [
        'name' => 'X',
        'segments' => [['type' => 'digits', 'width' => 3]],
    ])->assertForbidden();
    $this->get("/admin/products/patterns/{$pattern->id}/edit")->assertForbidden();
    $this->put("/admin/products/patterns/{$pattern->id}", [
        'name' => 'X',
        'status' => 'active',
    ])->assertForbidden();
    $this->delete("/admin/products/patterns/{$pattern->id}")->assertForbidden();
});
