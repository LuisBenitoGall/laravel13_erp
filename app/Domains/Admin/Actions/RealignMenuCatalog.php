<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\FunctionalityStatus;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Models\CompanyModule;
use App\Domains\Admin\Models\CompanyModuleAuthorization;
use App\Domains\Admin\Models\Functionality;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Support\MenuCatalogCache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Idempotente: Modules PDF mínimos, reassign Functionalities, retire admin/workspace,
 * migrar comodines Spatie.
 */
class RealignMenuCatalog
{
    /**
     * Legacy Spanish / interim slugs → English Module slug (name+slug EN = route segment).
     *
     * @var array<string, string>
     */
    private const MODULE_SLUG_RENAMES = [
        'cuenta' => 'account',
        'usuarios' => 'users',
        'empresas' => 'companies',
        'configuracion' => 'settings',
        'catalogue' => 'products',
        'productos' => 'products',
        'albaranes' => 'deliveries',
    ];

    /** @var array<string, list<string>> */
    private const FUNCTIONALITY_MAP = [
        'settings' => [
            'modules',
            'functionalities',
            'roles',
            'permissions',
            'countries',
            'currencies',
            'exchange-rates',
            'banks',
            'units',
            'stock-movements',
            'sectors',
            'payment-methods',
            'contents',
            'gallery',
            'accounts',
            'vat-types',
            'accounting-account-types',
            'company-module-authorizations',
        ],
        'companies' => ['companies', 'delegations', 'company-directory', 'workplaces', 'worksites', 'customers', 'customer-patterns', 'providers', 'provider-patterns', 'company-settings', 'company-sectors'],
        'users' => ['company-users', 'all-users', 'company-roles'],
        'account' => ['company-modules', 'profile'],
        'rrhh' => ['contract-types', 'employees', 'calendars', 'day-types'],
        'products' => ['catalogue', 'families', 'categories', 'tags', 'tariffs', 'profit-margins', 'product-patterns'],
        'stocks' => ['stores', 'inventory', 'lots'],
    ];

    public function __construct(
        private readonly CreateModule $createModule,
        private readonly CreateFunctionality $createFunctionality,
    ) {}

    public function handle(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        DB::transaction(function (): void {
            $this->renameLegacyModuleSlugs();
            $modules = $this->ensureModules();
            $this->ensureProfile($modules['account']);
            $this->ensureAllUsers($modules['users']);
            $this->ensureWorkplaces($modules['companies']);
            $this->ensureDelegations($modules['companies']);
            $this->ensureCustomers($modules['companies']);
            $this->ensureProviders($modules['companies']);
            $this->ensureCommercialPatterns($modules['companies']);
            $this->ensureWorksites($modules['companies']);
            $this->ensureCompanySettings($modules['companies']);
            $this->ensureExchangeRates($modules['settings']);
            $this->ensureStockMovements($modules['settings']);
            $this->ensurePaymentMethods($modules['settings']);
            $this->ensureContents($modules['settings']);
            $this->ensureGallery($modules['settings']);
            $this->ensureAccounts($modules['settings']);
            $this->ensureHrFunctionalities($modules['rrhh']);
            $this->ensureProductsFunctionalities($modules['products']);
            $this->ensureStocksFunctionalities($modules['stocks']);
            $this->reassignFunctionalities($modules);
            $this->applyModuleSort($modules);
            $this->applySettingsFunctionalitySort();
            $this->applyCompaniesFunctionalitySort();
            $this->applyHrFunctionalitySort();
            $this->applyProductsFunctionalitySort();
            $this->applyStocksFunctionalitySort();
            $this->migrateAccessPermissions();
            $this->retireLegacyModules($modules);
            $this->migrateCompanyLayers($modules);
        });

        MenuCatalogCache::forget();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * @return array<string, Module>
     */
    private function ensureModules(): array
    {
        $defs = [
            'dashboard' => [
                'name' => 'Dashboard',
                'label' => ['es' => 'Dashboard', 'en' => 'Dashboard', 'ca' => 'Dashboard'],
                'color' => '#0f172a',
                'icon' => 'home',
                'level' => ModuleLevel::Basic,
                'explanation' => [
                    'es' => 'Inicio del ERP',
                    'en' => 'ERP home',
                    'ca' => 'Inici de l\'ERP',
                ],
            ],
            'account' => [
                'name' => 'Account',
                'label' => ['es' => 'Cuenta', 'en' => 'Account', 'ca' => 'Compte'],
                'color' => '#7c3aed',
                'icon' => 'user',
                'level' => ModuleLevel::Basic,
                'explanation' => [
                    'es' => 'Mi cuenta y módulos de la empresa',
                    'en' => 'My account and company modules',
                    'ca' => 'El meu compte i mòduls de l\'empresa',
                ],
            ],
            'users' => [
                'name' => 'Users',
                'label' => ['es' => 'Usuarios', 'en' => 'Users', 'ca' => 'Usuaris'],
                'color' => '#0369a1',
                'icon' => 'users',
                'level' => ModuleLevel::Basic,
                'explanation' => [
                    'es' => 'Usuarios y roles de empresa',
                    'en' => 'Company users and roles',
                    'ca' => 'Usuaris i rols d\'empresa',
                ],
            ],
            'companies' => [
                'name' => 'Companies',
                'label' => ['es' => 'Empresas', 'en' => 'Companies', 'ca' => 'Empreses'],
                'color' => '#0369a1',
                'icon' => 'briefcase',
                'level' => ModuleLevel::Basic,
                'explanation' => [
                    'es' => 'Mis empresas',
                    'en' => 'My companies',
                    'ca' => 'Les meves empreses',
                ],
            ],
            'rrhh' => [
                'name' => 'RRHH',
                'label' => ['es' => 'RRHH', 'en' => 'HR', 'ca' => 'RRHH'],
                'color' => '#be185d',
                'icon' => 'user-cog',
                'level' => ModuleLevel::Optional,
                'explanation' => [
                    'es' => 'Tipos de contrato y empleados',
                    'en' => 'Contract types and employees',
                    'ca' => 'Tipus de contracte i empleats',
                ],
            ],
            'products' => [
                'name' => 'Products',
                'label' => ['es' => 'Catálogo', 'en' => 'Catalogue', 'ca' => 'Catàleg'],
                'color' => '#c2410c',
                'icon' => 'package',
                'level' => ModuleLevel::Optional,
                'explanation' => [
                    'es' => 'Artículos, familias y taxonomía del catálogo',
                    'en' => 'Articles, families and catalogue taxonomy',
                    'ca' => 'Articles, famílies i taxonomia del catàleg',
                ],
            ],
            'stocks' => [
                'name' => 'Stocks',
                'label' => ['es' => 'Stocks', 'en' => 'Stocks', 'ca' => 'Stocks'],
                'color' => '#0f766e',
                'icon' => 'warehouse',
                'level' => ModuleLevel::Optional,
                'explanation' => [
                    'es' => 'Almacenes de la empresa',
                    'en' => 'Company stores',
                    'ca' => 'Magatzems de l\'empresa',
                ],
            ],
            'settings' => [
                'name' => 'Settings',
                'label' => ['es' => 'Configuración', 'en' => 'Settings', 'ca' => 'Configuració'],
                'color' => '#0f766e',
                'icon' => 'settings',
                'level' => ModuleLevel::AdminOnly,
                'explanation' => [
                    'es' => 'Catálogo y herramientas de plataforma',
                    'en' => 'Platform catalog and tools',
                    'ca' => 'Catàleg i eines de plataforma',
                ],
            ],
        ];

        $out = [];

        foreach ($defs as $slug => $def) {
            $module = Module::withTrashed()->where('slug', $slug)->first();

            if ($module === null) {
                $module = $this->createModule->handle([
                    'name' => $def['name'],
                    'label' => $def['label'],
                    'color' => $def['color'],
                    'icon' => $def['icon'],
                    'level' => $def['level']->value,
                    'status' => ModuleStatus::Active->value,
                    'explanation' => $def['explanation'],
                ]);
            } else {
                if ($module->trashed()) {
                    $module->restore();
                }

                $module->forceFill([
                    'name' => $def['name'],
                    'label' => $def['label'],
                    'color' => $def['color'],
                    'icon' => $def['icon'],
                    'level' => $def['level'],
                    'status' => ModuleStatus::Active,
                    'explanation' => $def['explanation'],
                ])->save();

                Permission::findOrCreate($slug.'.access');
            }

            $out[$slug] = $module->fresh();
        }

        return $out;
    }

    /** Rename Spanish/interim Module slugs to English before ensureModules. */
    private function renameLegacyModuleSlugs(): void
    {
        foreach (self::MODULE_SLUG_RENAMES as $from => $to) {
            $legacy = Module::withTrashed()->where('slug', $from)->first();

            if ($legacy === null) {
                continue;
            }

            $target = Module::withTrashed()->where('slug', $to)->first();

            if ($target !== null && $target->id !== $legacy->id) {
                Functionality::withTrashed()
                    ->where('module_id', $legacy->id)
                    ->update(['module_id' => $target->id]);

                CompanyModuleAuthorization::query()->withoutGlobalScope('company')
                    ->where('module_id', $legacy->id)
                    ->update(['module_id' => $target->id]);

                CompanyModule::query()->withoutGlobalScope('company')
                    ->where('module_id', $legacy->id)
                    ->update(['module_id' => $target->id]);

                if (! $legacy->trashed()) {
                    $legacy->delete();
                }

                $this->renamePermission($from.'.access', $to.'.access');

                continue;
            }

            $legacy->forceFill([
                'slug' => $to,
                'name' => match ($to) {
                    'account' => 'Account',
                    'users' => 'Users',
                    'companies' => 'Companies',
                    'settings' => 'Settings',
                    'products' => 'Products',
                    'deliveries' => 'Deliveries',
                },
            ])->save();

            $this->renamePermission($from.'.access', $to.'.access');
        }
    }

    private function ensureProfile(Module $cuenta): void
    {
        $existing = Functionality::withTrashed()->where('slug', 'profile')->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->forceFill([
                'module_id' => $cuenta->id,
                'label' => ['es' => 'Mi cuenta', 'en' => 'My account', 'ca' => 'El meu compte'],
                'status' => FunctionalityStatus::Active,
            ])->save();

            return;
        }

        $this->createFunctionality->handle([
            'module_id' => $cuenta->id,
            'name' => 'Profile',
            'slug' => 'profile',
            'label' => ['es' => 'Mi cuenta', 'en' => 'My account', 'ca' => 'El meu compte'],
            'status' => FunctionalityStatus::Active->value,
        ]);
    }

    private function ensureAllUsers(Module $usuarios): void
    {
        $existing = Functionality::withTrashed()->where('slug', 'all-users')->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->forceFill([
                'module_id' => $usuarios->id,
                'label' => [
                    'es' => 'Todos los usuarios',
                    'en' => 'All users',
                    'ca' => 'Tots els usuaris',
                ],
                'status' => FunctionalityStatus::Active,
            ])->save();

            return;
        }

        $this->createFunctionality->handle([
            'module_id' => $usuarios->id,
            'name' => 'All users',
            'slug' => 'all-users',
            'label' => [
                'es' => 'Todos los usuarios',
                'en' => 'All users',
                'ca' => 'Tots els usuaris',
            ],
            'status' => FunctionalityStatus::Active->value,
        ]);
    }

    private function ensureWorkplaces(Module $empresas): void
    {
        $existing = Functionality::withTrashed()->where('slug', 'workplaces')->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->forceFill([
                'module_id' => $empresas->id,
                'label' => [
                    'es' => 'Centros de trabajo',
                    'en' => 'Workplaces',
                    'ca' => 'Centres de treball',
                ],
                'status' => FunctionalityStatus::Active,
            ])->save();

            return;
        }

        $this->createFunctionality->handle([
            'module_id' => $empresas->id,
            'name' => 'Workplaces',
            'slug' => 'workplaces',
            'label' => [
                'es' => 'Centros de trabajo',
                'en' => 'Workplaces',
                'ca' => 'Centres de treball',
            ],
            'status' => FunctionalityStatus::Active->value,
        ]);
    }

    private function ensureDelegations(Module $empresas): void
    {
        $existing = Functionality::withTrashed()->where('slug', 'delegations')->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->forceFill([
                'module_id' => $empresas->id,
                'label' => [
                    'es' => 'Delegaciones',
                    'en' => 'Delegations',
                    'ca' => 'Delegacions',
                ],
                'status' => FunctionalityStatus::Active,
            ])->save();

            return;
        }

        $this->createFunctionality->handle([
            'module_id' => $empresas->id,
            'name' => 'Delegations',
            'slug' => 'delegations',
            'label' => [
                'es' => 'Delegaciones',
                'en' => 'Delegations',
                'ca' => 'Delegacions',
            ],
            'status' => FunctionalityStatus::Active->value,
        ]);
    }

    private function ensureCustomers(Module $empresas): void
    {
        $existing = Functionality::withTrashed()->where('slug', 'customers')->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->forceFill([
                'module_id' => $empresas->id,
                'label' => [
                    'es' => 'Clientes',
                    'en' => 'Customers',
                    'ca' => 'Clients',
                ],
                'status' => FunctionalityStatus::Active,
            ])->save();

            return;
        }

        $this->createFunctionality->handle([
            'module_id' => $empresas->id,
            'name' => 'Customers',
            'slug' => 'customers',
            'label' => [
                'es' => 'Clientes',
                'en' => 'Customers',
                'ca' => 'Clients',
            ],
            'status' => FunctionalityStatus::Active->value,
        ]);
    }

    private function ensureProviders(Module $empresas): void
    {
        $label = [
            'es' => 'Proveedores',
            'en' => 'Providers',
            'ca' => 'Proveïdors',
        ];
        $existing = Functionality::withTrashed()->where('slug', 'providers')->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->forceFill([
                'module_id' => $empresas->id,
                'label' => $label,
                'status' => FunctionalityStatus::Active,
            ])->save();

            return;
        }

        $this->createFunctionality->handle([
            'module_id' => $empresas->id,
            'name' => 'Providers',
            'slug' => 'providers',
            'label' => $label,
            'status' => FunctionalityStatus::Active->value,
        ]);
    }

    /** Patrones de códigos del vínculo comercial (`customer-patterns` / `provider-patterns`). */
    private function ensureCommercialPatterns(Module $empresas): void
    {
        $definitions = [
            'customer-patterns' => [
                'name' => 'Customer patterns',
                'label' => ['es' => 'Patrones de clientes', 'en' => 'Customer patterns', 'ca' => 'Patrons de clients'],
            ],
            'provider-patterns' => [
                'name' => 'Provider patterns',
                'label' => ['es' => 'Patrones de proveedores', 'en' => 'Provider patterns', 'ca' => 'Patrons de proveïdors'],
            ],
        ];

        foreach ($definitions as $slug => $definition) {
            $existing = Functionality::withTrashed()->where('slug', $slug)->first();

            if ($existing !== null) {
                if ($existing->trashed()) {
                    $existing->restore();
                }

                $existing->forceFill([
                    'module_id' => $empresas->id,
                    'label' => $definition['label'],
                    'status' => FunctionalityStatus::Active,
                ])->save();

                continue;
            }

            $this->createFunctionality->handle([
                'module_id' => $empresas->id,
                'name' => $definition['name'],
                'slug' => $slug,
                'label' => $definition['label'],
                'status' => FunctionalityStatus::Active->value,
            ]);
        }
    }

    private function ensureWorksites(Module $empresas): void
    {
        $existing = Functionality::withTrashed()->where('slug', 'worksites')->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->forceFill([
                'module_id' => $empresas->id,
                'label' => [
                    'es' => 'Centros de coste',
                    'en' => 'Cost centers',
                    'ca' => 'Centres de cost',
                ],
                'status' => FunctionalityStatus::Active,
            ])->save();

            return;
        }

        $this->createFunctionality->handle([
            'module_id' => $empresas->id,
            'name' => 'Worksites',
            'slug' => 'worksites',
            'label' => [
                'es' => 'Centros de coste',
                'en' => 'Cost centers',
                'ca' => 'Centres de cost',
            ],
            'status' => FunctionalityStatus::Active->value,
        ]);
    }

    private function ensureCompanySettings(Module $empresas): void
    {
        $existing = Functionality::withTrashed()->where('slug', 'company-settings')->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->forceFill([
                'module_id' => $empresas->id,
                'label' => [
                    'es' => 'Configuración de la empresa',
                    'en' => 'Company settings',
                    'ca' => 'Configuració de l\'empresa',
                ],
                'status' => FunctionalityStatus::Active,
            ])->save();

            return;
        }

        $this->createFunctionality->handle([
            'module_id' => $empresas->id,
            'name' => 'Company settings',
            'slug' => 'company-settings',
            'label' => [
                'es' => 'Configuración de la empresa',
                'en' => 'Company settings',
                'ca' => 'Configuració de l\'empresa',
            ],
            'status' => FunctionalityStatus::Active->value,
        ]);
    }

    private function ensureExchangeRates(Module $configuracion): void
    {
        $existing = Functionality::withTrashed()->where('slug', 'exchange-rates')->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->forceFill([
                'module_id' => $configuracion->id,
                'label' => [
                    'es' => 'Conversión monedas',
                    'en' => 'Currency conversion',
                    'ca' => 'Conversió de monedes',
                ],
                'status' => FunctionalityStatus::Active,
            ])->save();

            return;
        }

        $this->createFunctionality->handle([
            'module_id' => $configuracion->id,
            'name' => 'Exchange rates',
            'slug' => 'exchange-rates',
            'label' => [
                'es' => 'Conversión monedas',
                'en' => 'Currency conversion',
                'ca' => 'Conversió de monedes',
            ],
            'status' => FunctionalityStatus::Active->value,
        ]);
    }

    private function ensureStockMovements(Module $configuracion): void
    {
        $label = [
            'es' => 'Tipos de movimiento',
            'en' => 'Stock movements',
            'ca' => 'Tipus de moviment',
        ];
        $existing = Functionality::withTrashed()->where('slug', 'stock-movements')->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->forceFill([
                'module_id' => $configuracion->id,
                'name' => 'Stock movements',
                'label' => $label,
                'status' => FunctionalityStatus::Active,
            ])->save();

            return;
        }

        $this->createFunctionality->handle([
            'module_id' => $configuracion->id,
            'name' => 'Stock movements',
            'slug' => 'stock-movements',
            'label' => $label,
            'status' => FunctionalityStatus::Active->value,
        ]);
    }

    private function ensurePaymentMethods(Module $configuracion): void
    {
        $existing = Functionality::withTrashed()->where('slug', 'payment-methods')->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->forceFill([
                'module_id' => $configuracion->id,
                'label' => [
                    'es' => 'Métodos de pago',
                    'en' => 'Payment methods',
                    'ca' => 'Mètodes de pagament',
                ],
                'status' => FunctionalityStatus::Active,
            ])->save();

            return;
        }

        $this->createFunctionality->handle([
            'module_id' => $configuracion->id,
            'name' => 'Payment methods',
            'slug' => 'payment-methods',
            'label' => [
                'es' => 'Métodos de pago',
                'en' => 'Payment methods',
                'ca' => 'Mètodes de pagament',
            ],
            'status' => FunctionalityStatus::Active->value,
        ]);
    }

    private function ensureContents(Module $configuracion): void
    {
        $existing = Functionality::withTrashed()->where('slug', 'contents')->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->forceFill([
                'module_id' => $configuracion->id,
                'label' => [
                    'es' => 'Contenidos',
                    'en' => 'Contents',
                    'ca' => 'Continguts',
                ],
                'status' => FunctionalityStatus::Active,
            ])->save();

            return;
        }

        $this->createFunctionality->handle([
            'module_id' => $configuracion->id,
            'name' => 'Contents',
            'slug' => 'contents',
            'label' => [
                'es' => 'Contenidos',
                'en' => 'Contents',
                'ca' => 'Continguts',
            ],
            'status' => FunctionalityStatus::Active->value,
        ]);
    }

    private function ensureGallery(Module $configuracion): void
    {
        $existing = Functionality::withTrashed()->where('slug', 'gallery')->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->forceFill([
                'module_id' => $configuracion->id,
                'label' => [
                    'es' => 'Galería',
                    'en' => 'Gallery',
                    'ca' => 'Galeria',
                ],
                'status' => FunctionalityStatus::Active,
            ])->save();

            return;
        }

        $this->createFunctionality->handle([
            'module_id' => $configuracion->id,
            'name' => 'Gallery',
            'slug' => 'gallery',
            'label' => [
                'es' => 'Galería',
                'en' => 'Gallery',
                'ca' => 'Galeria',
            ],
            'status' => FunctionalityStatus::Active->value,
        ]);
    }

    private function ensureAccounts(Module $configuracion): void
    {
        $existing = Functionality::withTrashed()->where('slug', 'accounts')->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->forceFill([
                'module_id' => $configuracion->id,
                'label' => [
                    'es' => 'Cuentas',
                    'en' => 'Accounts',
                    'ca' => 'Comptes',
                ],
                'status' => FunctionalityStatus::Active,
            ])->save();

            return;
        }

        $this->createFunctionality->handle([
            'module_id' => $configuracion->id,
            'name' => 'Accounts',
            'slug' => 'accounts',
            'label' => [
                'es' => 'Cuentas',
                'en' => 'Accounts',
                'ca' => 'Comptes',
            ],
            'status' => FunctionalityStatus::Active->value,
        ]);
    }

    /** Functionalities de oleada 1 de RRHH (Module Optional `rrhh`). */
    private function ensureHrFunctionalities(Module $rrhh): void
    {
        $definitions = [
            'contract-types' => [
                'name' => 'Contract types',
                'label' => ['es' => 'Tipos de contrato', 'en' => 'Contract types', 'ca' => 'Tipus de contracte'],
            ],
            'employees' => [
                'name' => 'Employees',
                'label' => ['es' => 'Empleados', 'en' => 'Employees', 'ca' => 'Empleats'],
            ],
            'calendars' => [
                'name' => 'Calendars',
                'label' => ['es' => 'Calendarios', 'en' => 'Calendars', 'ca' => 'Calendaris'],
            ],
            'day-types' => [
                'name' => 'Day types',
                'label' => ['es' => 'Tipos de jornada', 'en' => 'Day types', 'ca' => 'Tipus de jornada'],
            ],
        ];

        foreach ($definitions as $slug => $definition) {
            $existing = Functionality::withTrashed()->where('slug', $slug)->first();

            if ($existing !== null) {
                if ($existing->trashed()) {
                    $existing->restore();
                }

                $existing->forceFill([
                    'module_id' => $rrhh->id,
                    'label' => $definition['label'],
                    'status' => FunctionalityStatus::Active,
                ])->save();

                continue;
            }

            $this->createFunctionality->handle([
                'module_id' => $rrhh->id,
                'name' => $definition['name'],
                'slug' => $slug,
                'label' => $definition['label'],
                'status' => FunctionalityStatus::Active->value,
            ]);
        }
    }

    private function applySettingsFunctionalitySort(): void
    {
        $this->fillMissingFunctionalitySort(self::FUNCTIONALITY_MAP['settings']);
    }

    /** Orden Empresas: … worksites, customers, customer-patterns, providers, provider-patterns, company-settings … */
    private function applyCompaniesFunctionalitySort(): void
    {
        $this->fillMissingFunctionalitySort(self::FUNCTIONALITY_MAP['companies']);
    }

    private function applyHrFunctionalitySort(): void
    {
        $this->fillMissingFunctionalitySort(self::FUNCTIONALITY_MAP['rrhh']);
    }

    private function applyProductsFunctionalitySort(): void
    {
        $this->fillMissingFunctionalitySort(self::FUNCTIONALITY_MAP['products']);
    }

    private function applyStocksFunctionalitySort(): void
    {
        $this->fillMissingFunctionalitySort(self::FUNCTIONALITY_MAP['stocks']);
    }

    /** Functionalities de Stocks: Almacenes, Inventario y Lotes (Module Optional `stocks`). */
    private function ensureStocksFunctionalities(Module $stocks): void
    {
        $defs = [
            [
                'slug' => 'stores',
                'name' => 'Stores',
                'label' => ['es' => 'Almacenes', 'en' => 'Stores', 'ca' => 'Magatzems'],
            ],
            [
                'slug' => 'inventory',
                'name' => 'Inventory',
                'label' => ['es' => 'Inventario', 'en' => 'Inventory', 'ca' => 'Inventari'],
            ],
            [
                'slug' => 'lots',
                'name' => 'Lots',
                'label' => ['es' => 'Lotes', 'en' => 'Lots', 'ca' => 'Lots'],
            ],
        ];

        foreach ($defs as $def) {
            $existing = Functionality::withTrashed()->where('slug', $def['slug'])->first();

            if ($existing !== null) {
                if ($existing->trashed()) {
                    $existing->restore();
                }

                $existing->forceFill([
                    'module_id' => $stocks->id,
                    'name' => $def['name'],
                    'label' => $def['label'],
                    'status' => FunctionalityStatus::Active,
                ])->save();

                continue;
            }

            $this->createFunctionality->handle([
                'module_id' => $stocks->id,
                'name' => $def['name'],
                'slug' => $def['slug'],
                'label' => $def['label'],
                'status' => FunctionalityStatus::Active->value,
            ]);
        }
    }

    /**
     * Provisión de `sort` solo donde es NULL: el orden manual (reordenado desde Module
     * Edit) prevalece sobre el mapa canónico. Una fila NULL recibe `(index+1)*10` si cabe
     * entre su predecesora del mapa y la siguiente sucesora del mapa con `sort`; si no,
     * el hueco intermedio, sin tocar los `sort` existentes.
     *
     * @param  list<string>  $slugs
     */
    private function fillMissingFunctionalitySort(array $slugs): void
    {
        $previousSort = null;

        foreach ($slugs as $index => $slug) {
            $functionality = Functionality::withTrashed()->where('slug', $slug)->first();

            if ($functionality === null) {
                continue;
            }

            if ($functionality->sort === null) {
                $sort = $this->sortAfter(
                    $functionality,
                    array_slice($slugs, $index + 1),
                    $previousSort,
                    ($index + 1) * 10,
                );

                Functionality::withTrashed()->whereKey($functionality->id)->update(['sort' => $sort]);
                $previousSort = $sort;

                continue;
            }

            $previousSort = (int) $functionality->sort;
        }
    }

    /**
     * @param  list<string>  $successorSlugs
     */
    private function sortAfter(Functionality $functionality, array $successorSlugs, ?int $previousSort, int $canonicalSort): int
    {
        if ($previousSort === null) {
            return $canonicalSort;
        }

        $nextSort = Functionality::withTrashed()
            ->where('module_id', $functionality->module_id)
            ->whereIn('slug', $successorSlugs)
            ->where('sort', '>', $previousSort)
            ->min('sort');

        if ($canonicalSort > $previousSort && ($nextSort === null || $canonicalSort < (int) $nextSort)) {
            return $canonicalSort;
        }

        if ($nextSort === null) {
            return $previousSort + 10;
        }

        $gap = (int) $nextSort - $previousSort;

        // Sin hueco entero: empata con la predecesora (desempate por slug en el menú).
        return $gap >= 2 ? $previousSort + intdiv($gap, 2) : $previousSort;
    }

    /**
     * @param  array<string, Module>  $modules
     */
    private function applyModuleSort(array $modules): void
    {
        $order = [
            'dashboard',
            'account',
            'users',
            'companies',
            'products',
            'stocks',
            'rrhh',
            'deliveries',
            'settings',
        ];

        foreach ($order as $index => $slug) {
            if (! isset($modules[$slug])) {
                $module = Module::withTrashed()->where('slug', $slug)->first();
                if ($module === null) {
                    continue;
                }
            } else {
                $module = $modules[$slug];
            }

            $module->forceFill(['sort' => ($index + 1) * 10])->save();
        }
    }

    /**
     * Functionalities bajo Module Optional `products`: `catalogue` (Artículos),
     * `families`, `categories`, `tags`, `tariffs`, `profit-margins` y
     * `product-patterns` (Artículos patrones).
     */
    private function ensureProductsFunctionalities(Module $products): void
    {
        foreach (['productos', 'products'] as $legacySlug) {
            $legacy = Functionality::withTrashed()->where('slug', $legacySlug)->first();

            if ($legacy === null) {
                continue;
            }

            $target = Functionality::withTrashed()->where('slug', 'catalogue')->first();

            if ($target !== null && $target->id !== $legacy->id) {
                if (! $legacy->trashed()) {
                    $legacy->delete();
                }
            } else {
                $legacy->forceFill([
                    'slug' => 'catalogue',
                    'name' => 'Catalogue',
                    'module_id' => $products->id,
                    'label' => ['es' => 'Artículos', 'en' => 'Articles', 'ca' => 'Articles'],
                    'status' => FunctionalityStatus::Active,
                ])->save();
            }

            foreach (['view', 'viewAny', 'create', 'update', 'delete'] as $ability) {
                $this->renamePermission($legacySlug.'.'.$ability, 'catalogue.'.$ability);
            }
        }

        $calendarios = Functionality::withTrashed()->where('slug', 'calendarios')->first();
        if ($calendarios !== null && ! $calendarios->trashed()) {
            $calendarios->delete();
        }

        $catalogue = Functionality::withTrashed()->where('slug', 'catalogue')->first();

        if ($catalogue !== null) {
            if ($catalogue->trashed()) {
                $catalogue->restore();
            }

            $catalogue->forceFill([
                'module_id' => $products->id,
                'name' => 'Catalogue',
                'label' => ['es' => 'Artículos', 'en' => 'Articles', 'ca' => 'Articles'],
                'status' => FunctionalityStatus::Active,
            ])->save();
        } else {
            $this->createFunctionality->handle([
                'module_id' => $products->id,
                'name' => 'Catalogue',
                'slug' => 'catalogue',
                'label' => ['es' => 'Artículos', 'en' => 'Articles', 'ca' => 'Articles'],
                'status' => FunctionalityStatus::Active->value,
            ]);
        }

        $families = Functionality::withTrashed()->where('slug', 'families')->first();

        if ($families !== null) {
            if ($families->trashed()) {
                $families->restore();
            }

            $families->forceFill([
                'module_id' => $products->id,
                'name' => 'Families',
                'label' => ['es' => 'Familias', 'en' => 'Families', 'ca' => 'Famílies'],
                'status' => FunctionalityStatus::Active,
            ])->save();
        } else {
            $this->createFunctionality->handle([
                'module_id' => $products->id,
                'name' => 'Families',
                'slug' => 'families',
                'label' => ['es' => 'Familias', 'en' => 'Families', 'ca' => 'Famílies'],
                'status' => FunctionalityStatus::Active->value,
            ]);
        }

        $categories = Functionality::withTrashed()->where('slug', 'categories')->first();

        if ($categories !== null) {
            if ($categories->trashed()) {
                $categories->restore();
            }

            $categories->forceFill([
                'module_id' => $products->id,
                'name' => 'Categories',
                'label' => ['es' => 'Categorías', 'en' => 'Categories', 'ca' => 'Categories'],
                'status' => FunctionalityStatus::Active,
            ])->save();
        } else {
            $this->createFunctionality->handle([
                'module_id' => $products->id,
                'name' => 'Categories',
                'slug' => 'categories',
                'label' => ['es' => 'Categorías', 'en' => 'Categories', 'ca' => 'Categories'],
                'status' => FunctionalityStatus::Active->value,
            ]);
        }

        $tags = Functionality::withTrashed()->where('slug', 'tags')->first();

        if ($tags !== null) {
            if ($tags->trashed()) {
                $tags->restore();
            }

            $tags->forceFill([
                'module_id' => $products->id,
                'name' => 'Tags',
                'label' => ['es' => 'Etiquetas', 'en' => 'Tags', 'ca' => 'Etiquetes'],
                'status' => FunctionalityStatus::Active,
            ])->save();
        } else {
            $this->createFunctionality->handle([
                'module_id' => $products->id,
                'name' => 'Tags',
                'slug' => 'tags',
                'label' => ['es' => 'Etiquetas', 'en' => 'Tags', 'ca' => 'Etiquetes'],
                'status' => FunctionalityStatus::Active->value,
            ]);
        }

        $tariffs = Functionality::withTrashed()->where('slug', 'tariffs')->first();

        if ($tariffs !== null) {
            if ($tariffs->trashed()) {
                $tariffs->restore();
            }

            $tariffs->forceFill([
                'module_id' => $products->id,
                'name' => 'Tariffs',
                'label' => ['es' => 'Tarifas', 'en' => 'Tariffs', 'ca' => 'Tarifes'],
                'status' => FunctionalityStatus::Active,
            ])->save();
        } else {
            $this->createFunctionality->handle([
                'module_id' => $products->id,
                'name' => 'Tariffs',
                'slug' => 'tariffs',
                'label' => ['es' => 'Tarifas', 'en' => 'Tariffs', 'ca' => 'Tarifes'],
                'status' => FunctionalityStatus::Active->value,
            ]);
        }

        $profitMarginsLabel = [
            'es' => 'Márgenes de beneficio',
            'en' => 'Profit margins',
            'ca' => 'Marges de benefici',
        ];
        $profitMargins = Functionality::withTrashed()->where('slug', 'profit-margins')->first();

        if ($profitMargins !== null) {
            if ($profitMargins->trashed()) {
                $profitMargins->restore();
            }

            $profitMargins->forceFill([
                'module_id' => $products->id,
                'name' => 'Profit margins',
                'label' => $profitMarginsLabel,
                'status' => FunctionalityStatus::Active,
            ])->save();
        } else {
            $this->createFunctionality->handle([
                'module_id' => $products->id,
                'name' => 'Profit margins',
                'slug' => 'profit-margins',
                'label' => $profitMarginsLabel,
                'status' => FunctionalityStatus::Active->value,
            ]);
        }

        $patternsLabel = ['es' => 'Artículos patrones', 'en' => 'Article patterns', 'ca' => 'Patrons d\'articles'];
        $patterns = Functionality::withTrashed()->where('slug', 'product-patterns')->first();

        if ($patterns !== null) {
            if ($patterns->trashed()) {
                $patterns->restore();
            }

            $patterns->forceFill([
                'module_id' => $products->id,
                'name' => 'Product patterns',
                'label' => $patternsLabel,
                'status' => FunctionalityStatus::Active,
            ])->save();
        } else {
            $this->createFunctionality->handle([
                'module_id' => $products->id,
                'name' => 'Product patterns',
                'slug' => 'product-patterns',
                'label' => $patternsLabel,
                'status' => FunctionalityStatus::Active->value,
            ]);
        }
    }

    /**
     * @param  array<string, Module>  $modules
     */
    private function reassignFunctionalities(array $modules): void
    {
        foreach (self::FUNCTIONALITY_MAP as $moduleSlug => $functionalitySlugs) {
            $module = $modules[$moduleSlug];

            foreach ($functionalitySlugs as $slug) {
                $functionality = Functionality::withTrashed()->where('slug', $slug)->first();

                if ($functionality === null) {
                    continue;
                }

                if ($functionality->trashed()) {
                    $functionality->restore();
                }

                $status = $slug === 'functionalities'
                    ? FunctionalityStatus::Inactive
                    : FunctionalityStatus::Active;

                $payload = [
                    'module_id' => $module->id,
                    'status' => $status,
                ];

                if ($slug === 'company-modules') {
                    $payload['label'] = [
                        'es' => 'Mis módulos',
                        'en' => 'My modules',
                        'ca' => 'Els meus mòduls',
                    ];
                }

                $functionality->forceFill($payload)->save();
            }
        }
    }

    private function migrateAccessPermissions(): void
    {
        $this->renamePermission('admin.access', 'settings.access');
        $this->renamePermission('configuracion.access', 'settings.access');
        $this->renamePermission('cuenta.access', 'account.access');
        $this->renamePermission('usuarios.access', 'users.access');
        $this->renamePermission('empresas.access', 'companies.access');
        $this->renamePermission('catalogue.access', 'products.access');
        $this->renamePermission('productos.access', 'products.access');

        $workspace = Permission::query()->where('name', 'workspace.access')->first();

        if ($workspace !== null) {
            foreach (['dashboard', 'account', 'users', 'companies'] as $slug) {
                $this->copyPermissionGrants($workspace, $this->ensurePermission($slug.'.access'));
            }

            $workspace->delete();
        }

        foreach (['dashboard', 'account', 'users', 'companies', 'products', 'stocks', 'settings', 'rrhh'] as $slug) {
            $this->ensurePermission($slug.'.access');
        }
    }

    private function renamePermission(string $from, string $to): void
    {
        $source = Permission::query()->where('name', $from)->first();
        $target = $this->ensurePermission($to);

        if ($source === null) {
            return;
        }

        if ($source->id !== $target->id) {
            $this->copyPermissionGrants($source, $target);
            $source->delete();
        }
    }

    private function ensurePermission(string $name): Permission
    {
        Permission::findOrCreate($name);

        return Permission::query()->where('name', $name)->firstOrFail();
    }

    private function copyPermissionGrants(Permission $from, Permission $to): void
    {
        $roleIds = DB::table('role_has_permissions')
            ->where('permission_id', $from->id)
            ->pluck('role_id');

        foreach ($roleIds as $roleId) {
            DB::table('role_has_permissions')->insertOrIgnore([
                'permission_id' => $to->id,
                'role_id' => $roleId,
            ]);
        }

        $modelRows = DB::table('model_has_permissions')
            ->where('permission_id', $from->id)
            ->get();

        foreach ($modelRows as $row) {
            DB::table('model_has_permissions')->insertOrIgnore([
                'permission_id' => $to->id,
                'model_type' => $row->model_type,
                'model_id' => $row->model_id,
            ]);
        }
    }

    /**
     * @param  array<string, Module>  $modules
     */
    private function retireLegacyModules(array $modules): void
    {
        foreach (['admin', 'workspace'] as $slug) {
            $legacy = Module::withTrashed()->where('slug', $slug)->first();

            if ($legacy === null) {
                continue;
            }

            // Orphans should already be reassigned; force leftover to settings.
            Functionality::withTrashed()
                ->where('module_id', $legacy->id)
                ->update(['module_id' => $modules['settings']->id]);

            if (! $legacy->trashed()) {
                $legacy->delete();
            }

            $access = Permission::query()->where('name', $slug.'.access')->first();
            $access?->delete();
        }
    }

    /**
     * Companies that had workspace authorized/enabled get Basic modules layers.
     *
     * @param  array<string, Module>  $modules
     */
    private function migrateCompanyLayers(array $modules): void
    {
        $basics = [
            $modules['dashboard'],
            $modules['account'],
            $modules['users'],
            $modules['companies'],
        ];

        $companyIds = CompanyModuleAuthorization::query()
            ->withoutGlobalScope('company')
            ->pluck('company_id')
            ->merge(
                CompanyModule::query()->withoutGlobalScope('company')->pluck('company_id')
            )
            ->unique()
            ->values();

        foreach ($companyIds as $companyId) {
            foreach ($basics as $module) {
                CompanyModuleAuthorization::query()->withoutGlobalScope('company')->firstOrCreate([
                    'company_id' => $companyId,
                    'module_id' => $module->id,
                ]);

                CompanyModule::query()->withoutGlobalScope('company')->firstOrCreate([
                    'company_id' => $companyId,
                    'module_id' => $module->id,
                ]);
            }
        }
    }
}
