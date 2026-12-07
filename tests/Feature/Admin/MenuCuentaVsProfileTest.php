<?php

use App\Domains\Admin\Actions\CreateFunctionality;
use App\Domains\Admin\Actions\CreateModule;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\FunctionalityStatus;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Services\MenuBuilder;
use App\Domains\Admin\Support\MenuCatalogCache;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
    MenuCatalogCache::forget();

    Role::findOrCreate(Role::SUPER_ADMIN);

    $this->company = Company::factory()->create(['status' => CompanyStatus::Active]);

    // slug canónico = `account` (CreateModule slugifica `name`; R-URL-01 + module:account).
    $this->cuenta = app(CreateModule::class)->handle([
        'name' => 'Account',
        'label' => ['es' => 'Cuenta'],
        'color' => '#7c3aed',
        'icon' => 'user',
        'level' => ModuleLevel::Basic->value,
        'status' => ModuleStatus::Active->value,
    ]);

    app(CreateFunctionality::class)->handle([
        'module_id' => $this->cuenta->id,
        'name' => 'Profile',
        'slug' => 'profile',
        'label' => ['es' => 'Mi cuenta'],
        'status' => FunctionalityStatus::Active->value,
    ]);

    app(CreateFunctionality::class)->handle([
        'module_id' => $this->cuenta->id,
        'name' => 'Company modules',
        'slug' => 'company-modules',
        'label' => ['es' => 'Mis módulos'],
        'status' => FunctionalityStatus::Active->value,
    ]);

    enableModuleForCompany($this->company, 'account');
    MenuCatalogCache::forget();
});

it('expone admin.account.show y MenuBuilder profile no apunta a /account/profile', function () {
    expect(Route::has('admin.account.show'))->toBeTrue()
        ->and(Route::has('admin.account.renew'))->toBeTrue()
        ->and(Route::has('admin.profile.show'))->toBeTrue()
        ->and(Route::has('profile.show'))->toBeFalse()
        ->and(Route::has('account.show'))->toBeFalse();

    $user = User::factory()->create();
    $user->givePermissionTo([
        Permission::findOrCreate('account.access'),
        Permission::findOrCreate('profile.view'),
        Permission::findOrCreate('company-modules.view'),
    ]);
    withCurrentCompany($this->company);

    $menu = app(MenuBuilder::class)->forUser($user);
    $cuenta = collect($menu)->firstWhere('slug', 'account');
    $profileItem = collect($cuenta['functionalities'] ?? [])->firstWhere('slug', 'profile');
    $modulesItem = collect($cuenta['functionalities'] ?? [])->firstWhere('slug', 'company-modules');

    $hrefs = collect($cuenta['functionalities'] ?? [])->pluck('href')->all();

    expect($profileItem)->not->toBeNull()
        ->and($profileItem['label'])->toBe(__('mi_cuenta'))
        ->and($profileItem['href'])->toBe(route('admin.account.show', absolute: false))
        ->and($profileItem['href'])->not->toBe(route('admin.profile.show', absolute: false))
        ->and($modulesItem['href'])->toBe(route('admin.company-modules.index', absolute: false))
        ->and($hrefs)->not->toContain('/admin/account/profile')
        ->and($hrefs)->not->toContain(route('admin.profile.show', absolute: false));
});

it('GET /account muestra histórico con CTA a renovación', function () {
    $user = User::factory()->create();
    setPermissionsTeamId($this->company->id);
    $user->givePermissionTo([
        Permission::findOrCreate('account.access'),
        Permission::findOrCreate('profile.view'),
    ]);
    actingWithCompany($user, $this->company);

    $this->get(route('admin.account.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Account/Show')
            ->has('current')
            ->where('renewUrl', route('admin.account.renew', absolute: false)));
});

it('AsideNav fuerza sin activo en /account/profile y avatar sigue a /account/profile', function () {
    $aside = file_get_contents(resource_path('js/Components/AsideNav.tsx'));
    $menu = file_get_contents(resource_path('js/Components/Topbar/UserMenu.tsx'));
    $edit = file_get_contents(resource_path('js/Pages/Users/Edit.tsx'));

    expect($aside)->toContain('isUserProfilePath')
        ->and($aside)->toContain('/admin/account/profile/')
        ->and($menu)->toContain('href="/admin/account/profile"')
        ->and($menu)->toContain("t('perfil')")
        ->and($edit)->toContain("optionKey: 'perfil'")
        ->and($edit)->not->toMatch("/context === 'profile'\\s*\\?[\\s\\S]*optionKey: 'mi_cuenta'/");
});
