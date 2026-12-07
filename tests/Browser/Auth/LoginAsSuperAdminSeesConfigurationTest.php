<?php

use App\Domains\Admin\Actions\CreateFunctionality;
use App\Domains\Admin\Enums\FunctionalityStatus;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['session.driver' => 'file']);

    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

it('login como super admin ve Módulos aunque admin no esté encendido', function () {
    $admin = Module::factory()->create([
        'name' => 'Configuracion',
        'slug' => 'configuracion',
        'label' => ['es' => 'Configuración', 'en' => 'Settings'],
        'level' => ModuleLevel::AdminOnly,
        'status' => ModuleStatus::Active,
    ]);

    app(CreateFunctionality::class)->handle([
        'module_id' => $admin->id,
        'name' => 'Modules',
        'slug' => 'modules',
        'label' => ['es' => 'Módulos', 'en' => 'Modules'],
        'status' => FunctionalityStatus::Active->value,
    ]);

    app(CreateFunctionality::class)->handle([
        'module_id' => $admin->id,
        'name' => 'Functionalities',
        'slug' => 'functionalities',
        'label' => ['es' => 'Funcionalidades', 'en' => 'Functionalities'],
        'status' => FunctionalityStatus::Active->value,
    ]);

    $company = Company::factory()->create([
        'name' => 'ACME Shell',
        'tradename' => 'ACME Shell',
        'slug' => 'acme-shell',
    ]);

    $user = User::factory()->create([
        'name' => 'Super Shell',
        'email' => 'sa-shell@example.com',
        'password' => 'password',
    ]);
    $user->companies()->attach($company->id);

    Role::findOrCreate(Role::SUPER_ADMIN);
    $user->assignRole(Role::SUPER_ADMIN);

    $page = visit('/login');

    $page->fill('#d-login-email', 'sa-shell@example.com')
        ->fill('#d-login-password', 'password')
        ->click('form:has(#d-login-email) button[type="submit"]')
        ->assertPathIs('/admin/dashboard')
        ->assertSee('Dashboard')
        ->assertSee('Configuración')
        ->assertSee('ACME Shell')
        ->click('nav button:has-text("Configuración")')
        ->assertSee('Módulos')
        ->assertDontSee('Funcionalidades')
        ->click('nav a:has-text("Módulos")')
        ->assertPathIs('/admin/settings/modules')
        ->assertSee('Módulos')
        ->assertSee('Mostrar/ocultar columnas')
        ->assertSee('Acciones');
});
