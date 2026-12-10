<?php

use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Services\MenuBuilder;
use App\Domains\Catalog\Enums\TariffStatus;
use App\Domains\Catalog\Models\Tariff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/CatalogTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

it('expone rutas products.tariffs.*', function () {
    expect(Route::has('products.tariffs.index'))->toBeTrue()
        ->and(Route::has('products.tariffs.table'))->toBeTrue()
        ->and(Route::has('products.tariffs.create'))->toBeTrue()
        ->and(Route::has('products.tariffs.store'))->toBeTrue()
        ->and(Route::has('products.tariffs.edit'))->toBeTrue()
        ->and(Route::has('products.tariffs.update'))->toBeTrue()
        ->and(Route::has('products.tariffs.status'))->toBeTrue()
        ->and(Route::has('products.tariffs.destroy'))->toBeTrue();
});

it('CRUD de tarifas: slug auto; default Active; update no toca slug; soft delete; auditoría', function () {
    $company = Company::factory()->create();
    $user = actingTariffsUser($company);

    $this->post(route('products.tariffs.store'), [
        'name' => 'Mayoristas',
        'discount_rate' => '10',
        'description' => 'Dto. canal',
    ])->assertRedirect();

    $tariff = Tariff::query()->where('name', 'Mayoristas')->firstOrFail();

    expect($tariff->company_id)->toBe($company->id)
        ->and($tariff->slug)->toBe('mayoristas')
        ->and((string) $tariff->discount_rate)->toBe('10.0000')
        ->and($tariff->description)->toBe('Dto. canal')
        ->and($tariff->status)->toBe(TariffStatus::Active)
        ->and($tariff->created_by)->toBe($user->id)
        ->and($tariff->updated_by)->toBe($user->id);

    $originalSlug = $tariff->slug;

    $this->put(route('products.tariffs.update', $tariff), [
        'name' => 'Mayoristas plus',
        'discount_rate' => '12.5',
        'description' => null,
        'status' => TariffStatus::Inactive->value,
        'slug' => 'hacked-slug',
    ])->assertRedirect()
        ->assertSessionHasErrors(['slug']);

    expect($tariff->fresh()->slug)->toBe($originalSlug)
        ->and($tariff->fresh()->name)->toBe('Mayoristas')
        ->and($tariff->fresh()->status)->toBe(TariffStatus::Active);

    $this->put(route('products.tariffs.update', $tariff), [
        'name' => 'Mayoristas plus',
        'discount_rate' => '12.5',
        'description' => null,
        'status' => TariffStatus::Inactive->value,
    ])->assertRedirect();

    $tariff->refresh();

    expect($tariff->name)->toBe('Mayoristas plus')
        ->and($tariff->slug)->toBe($originalSlug)
        ->and((string) $tariff->discount_rate)->toBe('12.5000')
        ->and($tariff->status)->toBe(TariffStatus::Inactive)
        ->and($tariff->updated_by)->toBe($user->id);

    $this->get(route('products.tariffs.table'))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.name', 'Mayoristas plus')
        ->assertJsonPath('data.0.discount_rate', '12.5000');

    $this->get(route('products.tariffs.edit', $tariff))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Catalog/Tariffs/Edit')
            ->where('tariff.slug', $originalSlug)
            ->where('tariff.status', 'inactive'));

    $this->delete(route('products.tariffs.destroy', $tariff))
        ->assertRedirect(route('products.tariffs.index'));

    expect(Tariff::query()->whereKey($tariff->id)->exists())->toBeFalse()
        ->and(Tariff::withTrashed()->whereKey($tariff->id)->exists())->toBeTrue();
});

it('Index y Create renderizan páginas Inertia de Tariffs', function () {
    actingTariffsUser(Company::factory()->create());

    $this->get(route('products.tariffs.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Catalog/Tariffs/Index'));

    $this->get(route('products.tariffs.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Catalog/Tariffs/Create'));
});

it('valida name y discount_rate; slug prohibited', function () {
    actingTariffsUser(Company::factory()->create());

    $this->from(route('products.tariffs.create'))
        ->post(route('products.tariffs.store'), [
            'name' => '',
            'discount_rate' => '150',
            'slug' => 'manual',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors(['name', 'discount_rate', 'slug']);
});

it('aísla tarifas entre companies (R-TEN-05)', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();

    $tariffA = Tariff::factory()->create(['company_id' => $companyA->id, 'name' => 'Tar A']);
    $tariffB = Tariff::factory()->create(['company_id' => $companyB->id, 'name' => 'Tar B']);

    actingTariffsUser($companyA);

    expect(Tariff::query()->pluck('id')->all())
        ->toContain($tariffA->id)
        ->not->toContain($tariffB->id);

    $this->get(route('products.tariffs.table'))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.name', 'Tar A');

    $this->get(route('products.tariffs.edit', $tariffB))->assertNotFound();
    $this->put(route('products.tariffs.update', $tariffB), [
        'name' => 'Hacked',
        'discount_rate' => '1',
        'status' => 'active',
    ])->assertNotFound();
    $this->delete(route('products.tariffs.destroy', $tariffB))->assertNotFound();

    expect($tariffB->fresh()->name)->toBe('Tar B');
});

it('toggle de estado de fila devuelve el nuevo status', function () {
    $company = Company::factory()->create();
    actingTariffsUser($company);
    $tariff = Tariff::factory()->create([
        'company_id' => $company->id,
        'status' => TariffStatus::Active,
    ]);

    $this->patchJson(route('products.tariffs.status', $tariff), [
        'status' => TariffStatus::Inactive->value,
    ])->assertOk()->assertJson(['status' => 'inactive']);

    expect($tariff->fresh()->status)->toBe(TariffStatus::Inactive);

    $this->patchJson(route('products.tariffs.status', $tariff), [
        'status' => TariffStatus::Active->value,
    ])->assertOk()->assertJson(['status' => 'active']);

    expect($tariff->fresh()->status)->toBe(TariffStatus::Active);
});

it('responde 403 sin permiso de tariffs', function () {
    $company = Company::factory()->create();
    $tariff = Tariff::factory()->create(['company_id' => $company->id]);

    actingTariffsUser($company, ['products.access']);

    $this->get(route('products.tariffs.index'))->assertForbidden();
    $this->get(route('products.tariffs.table'))->assertForbidden();
    $this->get(route('products.tariffs.create'))->assertForbidden();
    $this->post(route('products.tariffs.store'), [
        'name' => 'X',
        'discount_rate' => '5',
    ])->assertForbidden();
    $this->get(route('products.tariffs.edit', $tariff))->assertForbidden();
    $this->put(route('products.tariffs.update', $tariff), [
        'name' => 'X',
        'discount_rate' => '5',
        'status' => 'active',
    ])->assertForbidden();
    $this->patchJson(route('products.tariffs.status', $tariff), [
        'status' => 'inactive',
    ])->assertForbidden();
    $this->delete(route('products.tariffs.destroy', $tariff))->assertForbidden();
});

it('menú Catálogo muestra Tarifas solo con tariffs.view', function () {
    ensureTariffsCatalog();
    ensureCatalogueCatalog();

    $company = Company::factory()->create();
    enableModuleForCompany($company, 'products');

    $withTariffs = actingTariffsUser($company);
    $entry = collect(app(MenuBuilder::class)->forUser($withTariffs))
        ->firstWhere('slug', 'products');
    expect(collect($entry['functionalities'] ?? [])->pluck('slug')->all())
        ->toContain('tariffs');

    $onlyCatalogue = actingCatalogueUser($company, ['products.access', 'catalogue.view']);
    $entry = collect(app(MenuBuilder::class)->forUser($onlyCatalogue))
        ->firstWhere('slug', 'products');
    expect(collect($entry['functionalities'] ?? [])->pluck('slug')->all())
        ->toContain('catalogue')
        ->not->toContain('tariffs');
});
