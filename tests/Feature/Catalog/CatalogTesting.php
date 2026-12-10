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
 * Helpers compartidos de los tests Feature de Catalog (no es un test).
 */
if (! function_exists('ensureCatalogueCatalog')) {
    /** Module `products` Optional Active + Functionality `catalogue` (+ permisos Spatie). */
    function ensureCatalogueCatalog(): Module
    {
        $module = Module::query()->where('slug', 'products')->first();

        if ($module === null) {
            $module = app(CreateModule::class)->handle([
                'name' => 'Products',
                'label' => ['es' => 'Productos', 'en' => 'Products', 'ca' => 'Productes'],
                'color' => '#c2410c',
                'icon' => 'package',
                'level' => ModuleLevel::Optional->value,
                'status' => ModuleStatus::Active->value,
            ]);
        }

        if (! Functionality::withTrashed()->where('slug', 'catalogue')->exists()) {
            app(CreateFunctionality::class)->handle([
                'module_id' => $module->id,
                'name' => 'Catalogue',
                'slug' => 'catalogue',
                'label' => ['es' => 'Catálogo', 'en' => 'Catalogue', 'ca' => 'Catàleg'],
                'status' => FunctionalityStatus::Active->value,
            ]);
        }

        return $module;
    }
}

if (! function_exists('cataloguePermissions')) {
    /** @return list<string> */
    function cataloguePermissions(): array
    {
        $names = ['products.access'];

        foreach (['view', 'viewAny', 'create', 'update', 'delete'] as $ability) {
            $names[] = "catalogue.{$ability}";
        }

        return $names;
    }
}

if (! function_exists('ensureFamiliesCatalog')) {
    /** Module `products` + Functionality `families` (+ permisos Spatie). */
    function ensureFamiliesCatalog(): Module
    {
        $module = ensureCatalogueCatalog();

        if (! Functionality::withTrashed()->where('slug', 'families')->exists()) {
            app(CreateFunctionality::class)->handle([
                'module_id' => $module->id,
                'name' => 'Families',
                'slug' => 'families',
                'label' => ['es' => 'Familias', 'en' => 'Families', 'ca' => 'Famílies'],
                'status' => FunctionalityStatus::Active->value,
            ]);
        }

        return $module;
    }
}

if (! function_exists('familiesPermissions')) {
    /** @return list<string> */
    function familiesPermissions(): array
    {
        $names = ['products.access'];

        foreach (['view', 'viewAny', 'create', 'update', 'delete'] as $ability) {
            $names[] = "families.{$ability}";
        }

        return $names;
    }
}

if (! function_exists('actingFamiliesUser')) {
    /**
     * Usuario miembro de $company con `products` autorizado/encendido y permisos families.
     *
     * @param  list<string>|null  $permissions
     */
    function actingFamiliesUser(Company $company, ?array $permissions = null): User
    {
        ensureFamiliesCatalog();
        enableModuleForCompany($company, 'products');

        $user = User::factory()->create(['status' => true]);
        actingWithCompany($user, $company);

        setPermissionsTeamId($company->id);
        $user->givePermissionTo(
            collect($permissions ?? familiesPermissions())
                ->map(fn (string $name) => Permission::findOrCreate($name))
                ->all(),
        );
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        return $user;
    }
}

if (! function_exists('actingCatalogueUser')) {
    /**
     * Usuario miembro de $company con `products` autorizado/encendido y permisos dados.
     *
     * @param  list<string>|null  $permissions
     */
    function actingCatalogueUser(Company $company, ?array $permissions = null): User
    {
        ensureCatalogueCatalog();
        enableModuleForCompany($company, 'products');

        $user = User::factory()->create(['status' => true]);
        actingWithCompany($user, $company);

        setPermissionsTeamId($company->id);
        $user->givePermissionTo(
            collect($permissions ?? cataloguePermissions())
                ->map(fn (string $name) => Permission::findOrCreate($name))
                ->all(),
        );
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        return $user;
    }
}

if (! function_exists('ensureCategoriesCatalog')) {
    /** Module `products` + Functionality `categories` (+ permisos Spatie). */
    function ensureCategoriesCatalog(): Module
    {
        $module = ensureCatalogueCatalog();

        if (! Functionality::withTrashed()->where('slug', 'categories')->exists()) {
            app(CreateFunctionality::class)->handle([
                'module_id' => $module->id,
                'name' => 'Categories',
                'slug' => 'categories',
                'label' => ['es' => 'Categorías', 'en' => 'Categories', 'ca' => 'Categories'],
                'status' => FunctionalityStatus::Active->value,
            ]);
        }

        return $module;
    }
}

if (! function_exists('categoriesPermissions')) {
    /** @return list<string> */
    function categoriesPermissions(): array
    {
        $names = ['products.access'];

        foreach (['view', 'viewAny', 'create', 'update', 'delete'] as $ability) {
            $names[] = "categories.{$ability}";
        }

        return $names;
    }
}

if (! function_exists('actingCategoriesUser')) {
    /**
     * Usuario miembro de $company con `products` autorizado/encendido y permisos categories.
     *
     * @param  list<string>|null  $permissions
     */
    function actingCategoriesUser(Company $company, ?array $permissions = null): User
    {
        ensureCategoriesCatalog();
        enableModuleForCompany($company, 'products');

        $user = User::factory()->create(['status' => true]);
        actingWithCompany($user, $company);

        setPermissionsTeamId($company->id);
        $user->givePermissionTo(
            collect($permissions ?? categoriesPermissions())
                ->map(fn (string $name) => Permission::findOrCreate($name))
                ->all(),
        );
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        return $user;
    }
}

if (! function_exists('ensureTagsCatalog')) {
    /** Module `products` + Functionality `tags` (+ permisos Spatie). */
    function ensureTagsCatalog(): Module
    {
        $module = ensureCatalogueCatalog();

        if (! Functionality::withTrashed()->where('slug', 'tags')->exists()) {
            app(CreateFunctionality::class)->handle([
                'module_id' => $module->id,
                'name' => 'Tags',
                'slug' => 'tags',
                'label' => ['es' => 'Etiquetas', 'en' => 'Tags', 'ca' => 'Etiquetes'],
                'status' => FunctionalityStatus::Active->value,
            ]);
        }

        return $module;
    }
}

if (! function_exists('tagsPermissions')) {
    /** @return list<string> */
    function tagsPermissions(): array
    {
        $names = ['products.access'];

        foreach (['view', 'viewAny', 'create', 'update', 'delete'] as $ability) {
            $names[] = "tags.{$ability}";
        }

        return $names;
    }
}

if (! function_exists('ensureTariffsCatalog')) {
    /** Module `products` + Functionality `tariffs` (+ permisos Spatie). */
    function ensureTariffsCatalog(): Module
    {
        $module = ensureCatalogueCatalog();

        if (! Functionality::withTrashed()->where('slug', 'tariffs')->exists()) {
            app(CreateFunctionality::class)->handle([
                'module_id' => $module->id,
                'name' => 'Tariffs',
                'slug' => 'tariffs',
                'label' => ['es' => 'Tarifas', 'en' => 'Tariffs', 'ca' => 'Tarifes'],
                'status' => FunctionalityStatus::Active->value,
            ]);
        }

        return $module;
    }
}

if (! function_exists('tariffsPermissions')) {
    /** @return list<string> */
    function tariffsPermissions(): array
    {
        $names = ['products.access'];

        foreach (['view', 'viewAny', 'create', 'update', 'delete'] as $ability) {
            $names[] = "tariffs.{$ability}";
        }

        return $names;
    }
}

if (! function_exists('actingTariffsUser')) {
    /**
     * Usuario miembro de $company con `products` autorizado/encendido y permisos tariffs.
     *
     * @param  list<string>|null  $permissions
     */
    function actingTariffsUser(Company $company, ?array $permissions = null): User
    {
        ensureTariffsCatalog();
        enableModuleForCompany($company, 'products');

        $user = User::factory()->create(['status' => true]);
        actingWithCompany($user, $company);

        setPermissionsTeamId($company->id);
        $user->givePermissionTo(
            collect($permissions ?? tariffsPermissions())
                ->map(fn (string $name) => Permission::findOrCreate($name))
                ->all(),
        );
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        return $user;
    }
}

if (! function_exists('ensureProfitMarginsCatalog')) {
    /** Module `products` + Functionality `profit-margins` (+ permisos Spatie). */
    function ensureProfitMarginsCatalog(): Module
    {
        $module = ensureCatalogueCatalog();

        if (! Functionality::withTrashed()->where('slug', 'profit-margins')->exists()) {
            app(CreateFunctionality::class)->handle([
                'module_id' => $module->id,
                'name' => 'Profit margins',
                'slug' => 'profit-margins',
                'label' => [
                    'es' => 'Márgenes de beneficio',
                    'en' => 'Profit margins',
                    'ca' => 'Marges de benefici',
                ],
                'status' => FunctionalityStatus::Active->value,
            ]);
        }

        return $module;
    }
}

if (! function_exists('profitMarginsPermissions')) {
    /** @return list<string> */
    function profitMarginsPermissions(): array
    {
        $names = ['products.access'];

        foreach (['view', 'viewAny', 'create', 'update', 'delete'] as $ability) {
            $names[] = "profit-margins.{$ability}";
        }

        return $names;
    }
}

if (! function_exists('actingProfitMarginsUser')) {
    /**
     * Usuario miembro de $company con `products` autorizado/encendido y permisos profit-margins.
     *
     * @param  list<string>|null  $permissions
     */
    function actingProfitMarginsUser(Company $company, ?array $permissions = null): User
    {
        ensureProfitMarginsCatalog();
        enableModuleForCompany($company, 'products');

        $user = User::factory()->create(['status' => true]);
        actingWithCompany($user, $company);

        setPermissionsTeamId($company->id);
        $user->givePermissionTo(
            collect($permissions ?? profitMarginsPermissions())
                ->map(fn (string $name) => Permission::findOrCreate($name))
                ->all(),
        );
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        return $user;
    }
}

if (! function_exists('ensureProductPatternsCatalog')) {
    /** Module `products` + Functionality `product-patterns` (+ permisos Spatie). */
    function ensureProductPatternsCatalog(): Module
    {
        $module = ensureCatalogueCatalog();

        if (! Functionality::withTrashed()->where('slug', 'product-patterns')->exists()) {
            app(CreateFunctionality::class)->handle([
                'module_id' => $module->id,
                'name' => 'Product patterns',
                'slug' => 'product-patterns',
                'label' => ['es' => 'Artículos patrones', 'en' => 'Article patterns', 'ca' => 'Patrons d\'articles'],
                'status' => FunctionalityStatus::Active->value,
            ]);
        }

        return $module;
    }
}

if (! function_exists('productPatternsPermissions')) {
    /** @return list<string> */
    function productPatternsPermissions(): array
    {
        $names = ['products.access'];

        foreach (['view', 'viewAny', 'create', 'update', 'delete'] as $ability) {
            $names[] = "product-patterns.{$ability}";
        }

        return $names;
    }
}

if (! function_exists('actingProductPatternsUser')) {
    /**
     * Usuario miembro de $company con `products` autorizado/encendido y permisos product-patterns.
     *
     * @param  list<string>|null  $permissions
     */
    function actingProductPatternsUser(Company $company, ?array $permissions = null): User
    {
        ensureProductPatternsCatalog();
        enableModuleForCompany($company, 'products');

        $user = User::factory()->create(['status' => true]);
        actingWithCompany($user, $company);

        setPermissionsTeamId($company->id);
        $user->givePermissionTo(
            collect($permissions ?? productPatternsPermissions())
                ->map(fn (string $name) => Permission::findOrCreate($name))
                ->all(),
        );
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        return $user;
    }
}

if (! function_exists('actingTagsUser')) {
    /**
     * Usuario miembro de $company con `products` autorizado/encendido y permisos tags.
     *
     * @param  list<string>|null  $permissions
     */
    function actingTagsUser(Company $company, ?array $permissions = null): User
    {
        ensureTagsCatalog();
        enableModuleForCompany($company, 'products');

        $user = User::factory()->create(['status' => true]);
        actingWithCompany($user, $company);

        setPermissionsTeamId($company->id);
        $user->givePermissionTo(
            collect($permissions ?? tagsPermissions())
                ->map(fn (string $name) => Permission::findOrCreate($name))
                ->all(),
        );
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        return $user;
    }
}
