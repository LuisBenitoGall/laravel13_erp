<?php

use App\Domains\Admin\Actions\CreateWorksiteLocation;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Enums\WorksiteLocationStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Country;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Province;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Models\Town;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
    Role::findOrCreate(Role::SUPER_ADMIN);
});

/**
 * @param  list<string>|null  $permissions  null = acceso completo a `worksites.*`
 */
function actingWorksiteLocationUser(Company $company, ?array $permissions = null): User
{
    if (! Module::query()->where('slug', 'companies')->exists()) {
        Module::factory()->create([
            'slug' => 'companies',
            'level' => ModuleLevel::Basic,
            'status' => ModuleStatus::Active,
        ]);
    }
    enableModuleForCompany($company, 'companies');

    $user = User::factory()->create(['status' => true]);
    actingWithCompany($user, $company);

    setPermissionsTeamId($company->id);
    $names = array_merge(['companies.access'], $permissions ?? [
        'worksites.view',
        'worksites.viewAny',
        'worksites.create',
        'worksites.update',
        'worksites.delete',
    ]);
    $user->givePermissionTo(
        collect($names)->map(fn (string $name) => Permission::findOrCreate($name))->all(),
    );
    $user->unsetRelation('roles');
    $user->unsetRelation('permissions');

    return $user;
}

function geoTown(): Town
{
    $country = Country::factory()->create(['name' => 'España']);
    $province = Province::factory()->create(['country_id' => $country->id, 'name' => 'Madrid']);

    return Town::factory()->create(['province_id' => $province->id, 'name' => 'Alcalá']);
}

it('esquema worksite_locations con company_id denormalizado y relación Worksite::locations', function () {
    foreach ([
        'company_id', 'worksite_id', 'address', 'cp', 'town_id', 'featured', 'status',
        'created_by', 'updated_by', 'created_at', 'deleted_at',
    ] as $column) {
        expect(Schema::hasColumn('worksite_locations', $column))->toBeTrue();
    }

    $location = WorksiteLocation::factory()->create();
    $worksite = Worksite::query()->with('locations')->findOrFail($location->worksite_id);

    expect($location->company_id)->toBe($worksite->company_id)
        ->and($location->status)->toBe(WorksiteLocationStatus::Active)
        ->and($location->featured)->toBeFalse()
        ->and($worksite->relationLoaded('locations'))->toBeTrue()
        ->and($worksite->locations->pluck('id')->all())->toBe([$location->id]);
});

it('alta bajo un CC: worksite_id, company_id del padre, primera featured y Auditable (V-20)', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $user = actingWorksiteLocationUser($company);
    $worksite = Worksite::factory()->create(['company_id' => $company->id]);
    $town = geoTown();

    $this->post(route('admin.worksites.locations.store', $worksite), [
        'address' => 'Calle Mayor 1',
        'cp' => '28801',
        'town_id' => $town->id,
        'featured' => false,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $first = WorksiteLocation::query()->where('address', 'Calle Mayor 1')->firstOrFail();
    expect($first->worksite_id)->toBe($worksite->id)
        ->and($first->company_id)->toBe($company->id)
        ->and($first->featured)->toBeTrue()
        ->and($first->status)->toBe(WorksiteLocationStatus::Active)
        ->and($first->created_by)->toBe($user->id)
        ->and($first->updated_by)->toBe($user->id);

    $this->post(route('admin.worksites.locations.store', $worksite), [
        'address' => 'Avenida Sur 2',
    ])->assertSessionHasNoErrors();

    $second = WorksiteLocation::query()->where('address', 'Avenida Sur 2')->firstOrFail();
    expect($second->featured)->toBeFalse()
        ->and($first->fresh()->featured)->toBeTrue();

    $editor = actingWorksiteLocationUser($company);
    $this->put(route('admin.worksites.locations.update', [$worksite, $second]), [
        'address' => 'Avenida Sur 2B',
        'cp' => '',
        'town_id' => '',
        'featured' => true,
        'status' => WorksiteLocationStatus::Inactive->value,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $second->refresh();
    expect($second->address)->toBe('Avenida Sur 2B')
        ->and($second->featured)->toBeTrue()
        ->and($second->status)->toBe(WorksiteLocationStatus::Inactive)
        ->and($second->updated_by)->toBe($editor->id)
        ->and($second->created_by)->toBe($user->id)
        ->and($first->fresh()->featured)->toBeFalse();
});

it('principal único por Worksite: marcar una desmarca solo la del mismo CC', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteLocationUser($company);
    $worksite = Worksite::factory()->create(['company_id' => $company->id]);
    $otherWorksite = Worksite::factory()->create(['company_id' => $company->id]);
    $create = app(CreateWorksiteLocation::class);

    $a = $create->handle($worksite, ['address' => 'A']);
    $b = $create->handle($worksite, ['address' => 'B', 'featured' => true]);
    $other = $create->handle($otherWorksite, ['address' => 'Otro']);

    expect($a->fresh()->featured)->toBeFalse()
        ->and($b->fresh()->featured)->toBeTrue()
        ->and($other->fresh()->featured)->toBeTrue()
        ->and($worksite->locations()->where('featured', true)->count())->toBe(1);
});

it('soft-deleted no cuenta como existente para el default featured de alta', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteLocationUser($company);
    $worksite = Worksite::factory()->create(['company_id' => $company->id]);
    $create = app(CreateWorksiteLocation::class);

    $create->handle($worksite, ['address' => 'Vieja'])->delete();
    $fresh = $create->handle($worksite, ['address' => 'Nueva']);

    expect($fresh->featured)->toBeTrue();

    $this->get(route('admin.worksites.edit', $worksite))
        ->assertInertia(fn (Assert $page) => $page->where('location_default_featured', false));
});

it('valida address requerido, town_id existente y status del enum', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteLocationUser($company);
    $worksite = Worksite::factory()->create(['company_id' => $company->id]);

    $this->from(route('admin.worksites.edit', $worksite))
        ->post(route('admin.worksites.locations.store', $worksite), [
            'address' => '',
            'cp' => str_repeat('9', 17),
            'town_id' => 999999,
            'status' => 'archived',
        ])
        ->assertRedirect(route('admin.worksites.edit', $worksite))
        ->assertSessionHasErrors(['address', 'cp', 'town_id', 'status']);

    expect(WorksiteLocation::query()->count())->toBe(0);
});

it('table JSON del CC con campos sueltos (calle, cp, población, provincia, país) solo de ese worksite', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteLocationUser($company);
    $worksite = Worksite::factory()->create(['company_id' => $company->id]);
    $sibling = Worksite::factory()->create(['company_id' => $company->id]);
    $town = geoTown();

    $location = WorksiteLocation::factory()->featured()->create([
        'worksite_id' => $worksite->id,
        'address' => 'Calle Mayor 1',
        'cp' => '28801',
        'town_id' => $town->id,
    ]);
    WorksiteLocation::factory()->create(['worksite_id' => $sibling->id, 'address' => 'Ajena del hermano']);

    $this->getJson(route('admin.worksites.locations.table', $worksite))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $location->id)
        ->assertJsonPath('data.0.address', 'Calle Mayor 1')
        ->assertJsonPath('data.0.cp', '28801')
        ->assertJsonPath('data.0.town_name', 'Alcalá')
        ->assertJsonPath('data.0.province_name', 'Madrid')
        ->assertJsonPath('data.0.province_id', $town->province_id)
        ->assertJsonPath('data.0.country_name', 'España')
        ->assertJsonPath('data.0.featured', true)
        ->assertJsonPath('data.0.status', 'active')
        ->assertJsonMissing(['address' => 'Ajena del hermano'])
        ->assertJsonMissingPath('data.0.address_label');

    $this->getJson(route('admin.worksites.locations.table', [
        $worksite,
        'filter' => [['field' => 'town_name', 'type' => 'like', 'value' => 'Alcal']],
    ]))->assertOk()->assertJsonPath('total', 1);

    $this->getJson(route('admin.worksites.locations.table', [
        $worksite,
        'filter' => [['field' => 'town_name', 'type' => 'like', 'value' => 'Inexistente']],
    ]))->assertOk()->assertJsonPath('total', 0);

    $this->getJson(route('admin.worksites.locations.table', [
        $worksite,
        'filter' => [['field' => 'address', 'type' => 'like', 'value' => 'Mayor']],
    ]))->assertOk()->assertJsonPath('total', 1);

    $this->getJson(route('admin.worksites.locations.table', [
        $worksite,
        'filter' => [['field' => 'cp', 'type' => 'like', 'value' => '288']],
    ]))->assertOk()->assertJsonPath('total', 1);
});

it('toggle de estado de fila devuelve el nuevo status', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteLocationUser($company);
    $worksite = Worksite::factory()->create(['company_id' => $company->id]);
    $location = WorksiteLocation::factory()->create(['worksite_id' => $worksite->id]);

    $this->patchJson(route('admin.worksites.locations.status', [$worksite, $location]), [
        'status' => WorksiteLocationStatus::Inactive->value,
    ])->assertOk()->assertJson(['status' => 'inactive']);

    expect($location->fresh()->status)->toBe(WorksiteLocationStatus::Inactive);
});

it('mass activar/desactivar/eliminar solo aplican a locations del Worksite', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteLocationUser($company);
    $worksite = Worksite::factory()->create(['company_id' => $company->id]);
    $sibling = Worksite::factory()->create(['company_id' => $company->id]);
    [$a, $b] = WorksiteLocation::factory()->count(2)->create(['worksite_id' => $worksite->id])->all();
    $keep = WorksiteLocation::factory()->create(['worksite_id' => $worksite->id]);
    $foreign = WorksiteLocation::factory()->create(['worksite_id' => $sibling->id]);

    $this->post(route('admin.worksites.locations.bulk-status', $worksite), [
        'ids' => [$a->id, $b->id],
        'status' => WorksiteLocationStatus::Inactive->value,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($a->fresh()->status)->toBe(WorksiteLocationStatus::Inactive)
        ->and($b->fresh()->status)->toBe(WorksiteLocationStatus::Inactive)
        ->and($keep->fresh()->status)->toBe(WorksiteLocationStatus::Active);

    $this->post(route('admin.worksites.locations.bulk-status', $worksite), [
        'ids' => [$a->id],
        'status' => WorksiteLocationStatus::Active->value,
    ])->assertSessionHasNoErrors();
    expect($a->fresh()->status)->toBe(WorksiteLocationStatus::Active);

    $this->post(route('admin.worksites.locations.bulk-status', $worksite), [
        'ids' => [$foreign->id],
        'status' => WorksiteLocationStatus::Inactive->value,
    ])->assertSessionHasErrors(['ids.0']);
    $this->post(route('admin.worksites.locations.bulk-delete', $worksite), [
        'ids' => [$a->id, $foreign->id],
    ])->assertSessionHasErrors(['ids.1']);

    expect($foreign->fresh()->status)->toBe(WorksiteLocationStatus::Active)
        ->and($a->fresh()->trashed())->toBeFalse();

    $this->post(route('admin.worksites.locations.bulk-delete', $worksite), [
        'ids' => [$a->id, $b->id],
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(WorksiteLocation::withTrashed()->find($a->id)?->trashed())->toBeTrue()
        ->and(WorksiteLocation::withTrashed()->find($b->id)?->trashed())->toBeTrue()
        ->and($keep->fresh()->trashed())->toBeFalse()
        ->and($foreign->fresh()->trashed())->toBeFalse();
});

it('destroy de fila soft-deletea y la quita del listado', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteLocationUser($company);
    $worksite = Worksite::factory()->create(['company_id' => $company->id]);
    $location = WorksiteLocation::factory()->create(['worksite_id' => $worksite->id]);

    $this->delete(route('admin.worksites.locations.destroy', [$worksite, $location]))
        ->assertRedirect();

    expect(WorksiteLocation::withTrashed()->find($location->id)?->trashed())->toBeTrue();
    $this->getJson(route('admin.worksites.locations.table', $worksite))
        ->assertOk()
        ->assertJsonPath('total', 0);
});

it('aísla worksite_locations entre companies (R-TEN-05)', function () {
    $companyA = Company::factory()->create(['status' => CompanyStatus::Active]);
    $companyB = Company::factory()->create(['status' => CompanyStatus::Active]);
    $ownWorksite = Worksite::factory()->create(['company_id' => $companyA->id]);
    $foreignWorksite = Worksite::factory()->create(['company_id' => $companyB->id]);
    $own = WorksiteLocation::factory()->create(['worksite_id' => $ownWorksite->id, 'address' => 'Propia']);
    $foreign = WorksiteLocation::factory()->create(['worksite_id' => $foreignWorksite->id, 'address' => 'Ajena']);

    actingWorksiteLocationUser($companyA);

    expect(WorksiteLocation::query()->pluck('id')->all())
        ->toContain($own->id)
        ->not->toContain($foreign->id);

    $this->getJson(route('admin.worksites.locations.table', $foreignWorksite))->assertNotFound();
    $this->post(route('admin.worksites.locations.store', $foreignWorksite), ['address' => 'Hack'])
        ->assertNotFound();
    $this->put(route('admin.worksites.locations.update', [$foreignWorksite, $foreign]), [
        'address' => 'Hack',
        'status' => WorksiteLocationStatus::Active->value,
    ])->assertNotFound();
    // Location ajena colgada de un worksite propio: scoped binding → 404.
    $this->put(route('admin.worksites.locations.update', [$ownWorksite, $foreign]), [
        'address' => 'Hack',
        'status' => WorksiteLocationStatus::Active->value,
    ])->assertNotFound();
    $this->patchJson(route('admin.worksites.locations.status', [$ownWorksite, $foreign]))->assertNotFound();
    $this->delete(route('admin.worksites.locations.destroy', [$ownWorksite, $foreign]))->assertNotFound();
    $this->post(route('admin.worksites.locations.bulk-delete', $ownWorksite), ['ids' => [$foreign->id]])
        ->assertSessionHasErrors(['ids.0']);

    $this->getJson(route('admin.worksites.locations.table', $ownWorksite))
        ->assertOk()
        ->assertJsonFragment(['address' => 'Propia'])
        ->assertJsonMissing(['address' => 'Ajena']);

    $foreignRow = WorksiteLocation::query()->withoutGlobalScope('company')->findOrFail($foreign->id);
    expect($foreignRow->address)->toBe('Ajena')
        ->and($foreignRow->trashed())->toBeFalse()
        ->and(WorksiteLocation::query()->withoutGlobalScope('company')->where('address', 'Hack')->exists())
        ->toBeFalse();
});

it('sin worksites.update no lista ni muta locations; borrar exige worksites.delete', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $worksite = Worksite::factory()->create(['company_id' => $company->id]);
    $location = WorksiteLocation::factory()->create(['worksite_id' => $worksite->id]);

    actingWorksiteLocationUser($company, ['worksites.view', 'worksites.viewAny', 'worksites.delete']);
    $this->getJson(route('admin.worksites.locations.table', $worksite))->assertForbidden();
    $this->post(route('admin.worksites.locations.store', $worksite), ['address' => 'X'])->assertForbidden();
    $this->put(route('admin.worksites.locations.update', [$worksite, $location]), [
        'address' => 'X',
        'status' => WorksiteLocationStatus::Active->value,
    ])->assertForbidden();
    $this->patchJson(route('admin.worksites.locations.status', [$worksite, $location]))->assertForbidden();
    $this->post(route('admin.worksites.locations.bulk-status', $worksite), [
        'ids' => [$location->id],
        'status' => WorksiteLocationStatus::Inactive->value,
    ])->assertForbidden();

    actingWorksiteLocationUser($company, ['worksites.view', 'worksites.viewAny', 'worksites.update']);
    $this->delete(route('admin.worksites.locations.destroy', [$worksite, $location]))->assertForbidden();
    $this->post(route('admin.worksites.locations.bulk-delete', $worksite), ['ids' => [$location->id]])
        ->assertForbidden();
    $this->get(route('admin.worksites.edit', $worksite))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('can.delete', false));

    expect($location->fresh()->address)->not->toBe('X')
        ->and($location->fresh()->status)->toBe(WorksiteLocationStatus::Active)
        ->and($location->fresh()->trashed())->toBeFalse();
});

it('cascada geo Workplace accesible con solo worksites.update (D4)', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $town = geoTown();
    $province = $town->province;

    actingWorksiteLocationUser($company, ['worksites.view', 'worksites.viewAny']);
    $this->getJson(route('admin.workplaces.geo.countries'))->assertForbidden();

    actingWorksiteLocationUser($company, ['worksites.view', 'worksites.viewAny', 'worksites.update']);
    $this->getJson(route('admin.workplaces.geo.countries'))
        ->assertOk()
        ->assertJsonFragment(['name' => 'España']);
    $this->getJson(route('admin.workplaces.geo.provinces', $province->country_id))
        ->assertOk()
        ->assertJsonFragment(['name' => 'Madrid']);
    $this->getJson(route('admin.workplaces.geo.towns', $province))
        ->assertOk()
        ->assertJsonFragment(['name' => 'Alcalá']);
});

it('cascada geo Workplace accesible con solo worksites.create (alta abierta CP)', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $town = geoTown();
    $province = $town->province;

    actingWorksiteLocationUser($company, ['worksites.view', 'worksites.viewAny', 'worksites.create']);
    $this->getJson(route('admin.workplaces.geo.countries'))
        ->assertOk()
        ->assertJsonFragment(['name' => 'España']);
    $this->getJson(route('admin.workplaces.geo.provinces', $province->country_id))
        ->assertOk()
        ->assertJsonFragment(['name' => 'Madrid']);
    $this->getJson(route('admin.workplaces.geo.towns', $province))
        ->assertOk()
        ->assertJsonFragment(['name' => 'Alcalá']);
});

it('Edit Worksite: tab Direcciones sin placeholder, CTAs de barra y Eliminar CC redirige al Index', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteLocationUser($company);
    $worksite = Worksite::factory()->create(['company_id' => $company->id]);

    $this->get(route('admin.worksites.edit', $worksite))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Worksites/Edit')
            ->where('location_default_featured', true)
            ->where('can.delete', true));

    $edit = (string) file_get_contents(resource_path('js/Pages/Admin/Worksites/Edit.tsx'));
    $panel = (string) file_get_contents(resource_path('js/Pages/Admin/Worksites/components/WorksiteLocationsPanel.tsx'));

    expect($edit)->not->toContain('pestana_vacia_proximamente')
        ->and($edit)->toContain('WorksiteLocationsPanel')
        ->and($edit)->toContain('anadir_direccion')
        ->and($edit)->toContain("type: 'delete'")
        ->and($panel)->toContain('ServerTable')
        ->and($panel)->toContain('massActions')
        ->and($panel)->toContain('${baseUrl}/table')
        ->and($panel)->toContain('baseUrl')
        ->and($panel)->toContain("field: 'address'")
        ->and($panel)->toContain("field: 'cp'")
        ->and($panel)->toContain("field: 'town_name'")
        ->and($panel)->toContain("field: 'province_name'")
        ->and($panel)->toContain("field: 'country_name'")
        ->and($panel)->not->toContain('address_label');

    $this->from(route('admin.worksites.edit', $worksite))
        ->delete(route('admin.worksites.destroy', $worksite))
        ->assertRedirect(route('admin.worksites.index'));

    expect(Worksite::withTrashed()->find($worksite->id)?->trashed())->toBeTrue();
});
