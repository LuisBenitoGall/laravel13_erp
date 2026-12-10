<?php

use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Services\MenuBuilder;
use App\Domains\Catalog\Enums\ProfitMarginStatus;
use App\Domains\Catalog\Models\ProfitMargin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/CatalogTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

it('expone rutas products.profit-margins.*', function () {
    expect(Route::has('products.profit-margins.index'))->toBeTrue()
        ->and(Route::has('products.profit-margins.table'))->toBeTrue()
        ->and(Route::has('products.profit-margins.create'))->toBeTrue()
        ->and(Route::has('products.profit-margins.store'))->toBeTrue()
        ->and(Route::has('products.profit-margins.edit'))->toBeTrue()
        ->and(Route::has('products.profit-margins.update'))->toBeTrue()
        ->and(Route::has('products.profit-margins.status'))->toBeTrue()
        ->and(Route::has('products.profit-margins.destroy'))->toBeTrue();
});

it('CRUD de márgenes: slug auto; default Active; update no toca slug; soft delete; auditoría', function () {
    $company = Company::factory()->create();
    $user = actingProfitMarginsUser($company);

    $this->post(route('products.profit-margins.store'), [
        'name' => 'Estándar 20',
        'margin_rate' => '20',
        'description' => 'Margen canal',
    ])->assertRedirect();

    $profitMargin = ProfitMargin::query()->where('name', 'Estándar 20')->firstOrFail();

    expect($profitMargin->company_id)->toBe($company->id)
        ->and($profitMargin->slug)->toBe('estandar-20')
        ->and((string) $profitMargin->margin_rate)->toBe('20.0000')
        ->and($profitMargin->description)->toBe('Margen canal')
        ->and($profitMargin->status)->toBe(ProfitMarginStatus::Active)
        ->and($profitMargin->created_by)->toBe($user->id)
        ->and($profitMargin->updated_by)->toBe($user->id);

    $originalSlug = $profitMargin->slug;

    $this->put(route('products.profit-margins.update', $profitMargin), [
        'name' => 'Estándar 25',
        'margin_rate' => '25',
        'description' => null,
        'status' => ProfitMarginStatus::Inactive->value,
        'slug' => 'hacked-slug',
    ])->assertRedirect()
        ->assertSessionHasErrors(['slug']);

    expect($profitMargin->fresh()->slug)->toBe($originalSlug)
        ->and($profitMargin->fresh()->name)->toBe('Estándar 20')
        ->and($profitMargin->fresh()->status)->toBe(ProfitMarginStatus::Active);

    $this->put(route('products.profit-margins.update', $profitMargin), [
        'name' => 'Estándar 25',
        'margin_rate' => '25',
        'description' => null,
        'status' => ProfitMarginStatus::Inactive->value,
    ])->assertRedirect();

    $profitMargin->refresh();

    expect($profitMargin->name)->toBe('Estándar 25')
        ->and($profitMargin->slug)->toBe($originalSlug)
        ->and((string) $profitMargin->margin_rate)->toBe('25.0000')
        ->and($profitMargin->status)->toBe(ProfitMarginStatus::Inactive)
        ->and($profitMargin->updated_by)->toBe($user->id);

    $this->get(route('products.profit-margins.table'))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.name', 'Estándar 25')
        ->assertJsonPath('data.0.margin_rate', '25.0000');

    $this->get(route('products.profit-margins.edit', $profitMargin))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Catalog/ProfitMargins/Edit')
            ->where('profitMargin.slug', $originalSlug)
            ->where('profitMargin.status', 'inactive'));

    $this->delete(route('products.profit-margins.destroy', $profitMargin))
        ->assertRedirect(route('products.profit-margins.index'));

    expect(ProfitMargin::query()->whereKey($profitMargin->id)->exists())->toBeFalse()
        ->and(ProfitMargin::withTrashed()->whereKey($profitMargin->id)->exists())->toBeTrue();
});

it('Index y Create renderizan páginas Inertia de ProfitMargins', function () {
    actingProfitMarginsUser(Company::factory()->create());

    $this->get(route('products.profit-margins.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Catalog/ProfitMargins/Index'));

    $this->get(route('products.profit-margins.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Catalog/ProfitMargins/Create'));
});

it('valida name y margin_rate; slug prohibited', function () {
    actingProfitMarginsUser(Company::factory()->create());

    $this->from(route('products.profit-margins.create'))
        ->post(route('products.profit-margins.store'), [
            'name' => '',
            'margin_rate' => '150',
            'slug' => 'manual',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors(['name', 'margin_rate', 'slug']);
});

it('aísla márgenes entre companies (R-TEN-05)', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();

    $marginA = ProfitMargin::factory()->create(['company_id' => $companyA->id, 'name' => 'Mar A']);
    $marginB = ProfitMargin::factory()->create(['company_id' => $companyB->id, 'name' => 'Mar B']);

    actingProfitMarginsUser($companyA);

    expect(ProfitMargin::query()->pluck('id')->all())
        ->toContain($marginA->id)
        ->not->toContain($marginB->id);

    $this->get(route('products.profit-margins.table'))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.name', 'Mar A');

    $this->get(route('products.profit-margins.edit', $marginB))->assertNotFound();
    $this->put(route('products.profit-margins.update', $marginB), [
        'name' => 'Hacked',
        'margin_rate' => '1',
        'status' => 'active',
    ])->assertNotFound();
    $this->delete(route('products.profit-margins.destroy', $marginB))->assertNotFound();

    expect($marginB->fresh()->name)->toBe('Mar B');
});

it('toggle de estado de fila devuelve el nuevo status', function () {
    $company = Company::factory()->create();
    actingProfitMarginsUser($company);
    $profitMargin = ProfitMargin::factory()->create([
        'company_id' => $company->id,
        'status' => ProfitMarginStatus::Active,
    ]);

    $this->patchJson(route('products.profit-margins.status', $profitMargin), [
        'status' => ProfitMarginStatus::Inactive->value,
    ])->assertOk()->assertJson(['status' => 'inactive']);

    expect($profitMargin->fresh()->status)->toBe(ProfitMarginStatus::Inactive);

    $this->patchJson(route('products.profit-margins.status', $profitMargin), [
        'status' => ProfitMarginStatus::Active->value,
    ])->assertOk()->assertJson(['status' => 'active']);

    expect($profitMargin->fresh()->status)->toBe(ProfitMarginStatus::Active);
});

it('responde 403 sin permiso de profit-margins', function () {
    $company = Company::factory()->create();
    $profitMargin = ProfitMargin::factory()->create(['company_id' => $company->id]);

    actingProfitMarginsUser($company, ['products.access']);

    $this->get(route('products.profit-margins.index'))->assertForbidden();
    $this->get(route('products.profit-margins.table'))->assertForbidden();
    $this->get(route('products.profit-margins.create'))->assertForbidden();
    $this->post(route('products.profit-margins.store'), [
        'name' => 'X',
        'margin_rate' => '5',
    ])->assertForbidden();
    $this->get(route('products.profit-margins.edit', $profitMargin))->assertForbidden();
    $this->put(route('products.profit-margins.update', $profitMargin), [
        'name' => 'X',
        'margin_rate' => '5',
        'status' => 'active',
    ])->assertForbidden();
    $this->patchJson(route('products.profit-margins.status', $profitMargin), [
        'status' => 'inactive',
    ])->assertForbidden();
    $this->delete(route('products.profit-margins.destroy', $profitMargin))->assertForbidden();
});

it('menú Catálogo muestra Márgenes de beneficio solo con profit-margins.view', function () {
    ensureProfitMarginsCatalog();
    ensureCatalogueCatalog();

    $company = Company::factory()->create();
    enableModuleForCompany($company, 'products');

    $withMargins = actingProfitMarginsUser($company);
    $entry = collect(app(MenuBuilder::class)->forUser($withMargins))
        ->firstWhere('slug', 'products');
    expect(collect($entry['functionalities'] ?? [])->pluck('slug')->all())
        ->toContain('profit-margins');

    $onlyCatalogue = actingCatalogueUser($company, ['products.access', 'catalogue.view']);
    $entry = collect(app(MenuBuilder::class)->forUser($onlyCatalogue))
        ->firstWhere('slug', 'products');
    expect(collect($entry['functionalities'] ?? [])->pluck('slug')->all())
        ->toContain('catalogue')
        ->not->toContain('profit-margins');
});
