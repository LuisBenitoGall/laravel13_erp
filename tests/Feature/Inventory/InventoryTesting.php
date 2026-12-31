<?php

use App\Domains\Admin\Actions\CreateFunctionality;
use App\Domains\Admin\Actions\CreateModule;
use App\Domains\Admin\Enums\FunctionalityStatus;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Functionality;
use App\Domains\Admin\Models\Module;
use App\Models\User;
use Spatie\Permission\Models\Permission;

/**
 * Helpers compartidos de los tests Feature de Inventory (no es un test).
 */
if (! function_exists('ensureStocksCatalog')) {
    /** Module `stocks` Optional Active + Functionalities `stores`, `inventory` y `lots`. */
    function ensureStocksCatalog(): Module
    {
        $module = Module::query()->where('slug', 'stocks')->first();

        if ($module === null) {
            $module = app(CreateModule::class)->handle([
                'name' => 'Stocks',
                'label' => ['es' => 'Stocks', 'en' => 'Stocks', 'ca' => 'Stocks'],
                'color' => '#0f766e',
                'icon' => 'warehouse',
                'level' => ModuleLevel::Optional->value,
                'status' => ModuleStatus::Active->value,
            ]);
        }

        if (! Functionality::withTrashed()->where('slug', 'stores')->exists()) {
            app(CreateFunctionality::class)->handle([
                'module_id' => $module->id,
                'name' => 'Stores',
                'slug' => 'stores',
                'label' => ['es' => 'Almacenes', 'en' => 'Stores', 'ca' => 'Magatzems'],
                'status' => FunctionalityStatus::Active->value,
                'sort' => 10,
            ]);
        }

        if (! Functionality::withTrashed()->where('slug', 'inventory')->exists()) {
            app(CreateFunctionality::class)->handle([
                'module_id' => $module->id,
                'name' => 'Inventory',
                'slug' => 'inventory',
                'label' => ['es' => 'Inventario', 'en' => 'Inventory', 'ca' => 'Inventari'],
                'status' => FunctionalityStatus::Active->value,
                'sort' => 20,
            ]);
        }

        if (! Functionality::withTrashed()->where('slug', 'lots')->exists()) {
            app(CreateFunctionality::class)->handle([
                'module_id' => $module->id,
                'name' => 'Lots',
                'slug' => 'lots',
                'label' => ['es' => 'Lotes', 'en' => 'Lots', 'ca' => 'Lots'],
                'status' => FunctionalityStatus::Active->value,
                'sort' => 30,
            ]);
        }

        return $module;
    }
}

if (! function_exists('storesPermissions')) {
    /** @return list<string> */
    function storesPermissions(): array
    {
        $names = ['stocks.access'];

        foreach (['view', 'viewAny', 'create', 'update', 'delete'] as $ability) {
            $names[] = "stores.{$ability}";
        }

        return $names;
    }
}

if (! function_exists('inventoryPermissions')) {
    /** @return list<string> */
    function inventoryPermissions(): array
    {
        $names = ['stocks.access'];

        foreach (['view', 'viewAny', 'create', 'update', 'delete'] as $ability) {
            $names[] = "inventory.{$ability}";
        }

        return $names;
    }
}

if (! function_exists('lotsPermissions')) {
    /** @return list<string> */
    function lotsPermissions(): array
    {
        $names = ['stocks.access'];

        foreach (['view', 'viewAny', 'create', 'update', 'delete'] as $ability) {
            $names[] = "lots.{$ability}";
        }

        return $names;
    }
}

if (! function_exists('actingLotsUser')) {
    /**
     * Usuario miembro de $company con `stocks` y permisos lots.
     *
     * @param  list<string>|null  $permissions
     */
    function actingLotsUser(Company $company, ?array $permissions = null): User
    {
        ensureStocksCatalog();
        enableModuleForCompany($company, 'stocks');

        $user = User::factory()->create(['status' => true]);
        actingWithCompany($user, $company);

        setPermissionsTeamId($company->id);
        $user->givePermissionTo(
            collect($permissions ?? lotsPermissions())
                ->map(fn (string $name) => Permission::findOrCreate($name))
                ->all(),
        );
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        return $user;
    }
}

if (! function_exists('actingInventoryUser')) {
    /**
     * Usuario miembro de $company con `stocks` y permisos inventory.
     *
     * @param  list<string>|null  $permissions
     */
    function actingInventoryUser(Company $company, ?array $permissions = null): User
    {
        ensureStocksCatalog();
        enableModuleForCompany($company, 'stocks');

        $user = User::factory()->create(['status' => true]);
        actingWithCompany($user, $company);

        setPermissionsTeamId($company->id);
        $user->givePermissionTo(
            collect($permissions ?? inventoryPermissions())
                ->map(fn (string $name) => Permission::findOrCreate($name))
                ->all(),
        );
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        return $user;
    }
}

if (! function_exists('actingStoresUser')) {
    /**
     * Usuario miembro de $company con `stocks` autorizado/encendido y permisos stores.
     *
     * @param  list<string>|null  $permissions
     */
    function actingStoresUser(Company $company, ?array $permissions = null): User
    {
        ensureStocksCatalog();
        enableModuleForCompany($company, 'stocks');

        $user = User::factory()->create(['status' => true]);
        actingWithCompany($user, $company);

        setPermissionsTeamId($company->id);
        $user->givePermissionTo(
            collect($permissions ?? storesPermissions())
                ->map(fn (string $name) => Permission::findOrCreate($name))
                ->all(),
        );
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        return $user;
    }
}
