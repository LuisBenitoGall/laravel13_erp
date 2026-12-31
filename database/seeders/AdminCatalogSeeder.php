<?php

namespace Database\Seeders;

use App\Domains\Admin\Actions\AssignCompanyRole;
use App\Domains\Admin\Actions\AuthorizeModuleForCompany;
use App\Domains\Admin\Actions\CreateCompany;
use App\Domains\Admin\Actions\CreateFunctionality;
use App\Domains\Admin\Actions\EnsureCompanyDefaultRoles;
use App\Domains\Admin\Actions\RealignMenuCatalog;
use App\Domains\Admin\Actions\SyncManagerPermissionsForCompany;
use App\Domains\Admin\Enums\AccountStatus;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\FunctionalityStatus;
use App\Domains\Admin\Models\Account;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Functionality;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class AdminCatalogSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId(null);

        try {
            Role::findOrCreate(Role::SUPER_ADMIN);

            foreach ([
                [Role::MANAGER, 'Default company manager (permissions via sync)'],
                [Role::GUEST, 'Default company guest (empty permissions by default)'],
            ] as [$templateName, $description]) {
                $template = Role::findOrCreate($templateName);
                $template->forceFill([
                    'universal' => true,
                    'description' => $description,
                ])->save();
            }

            $email = (string) config('superadmin.email');
            $password = (string) config('superadmin.password');

            if ($email === '' || $password === '') {
                throw new \RuntimeException('SUPERADMIN_EMAIL/SUPERADMIN_PASSWORD must be set (config/superadmin.php).');
            }

            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => (string) config('superadmin.name'),
                    'password' => Hash::make($password),
                    'status' => true,
                ],
            );

            if (! $user->status) {
                $user->forceFill(['status' => true])->save();
            }

            if (! $user->hasRole(Role::SUPER_ADMIN)) {
                $user->assignRole(Role::SUPER_ADMIN);
            }

            app(RealignMenuCatalog::class)->handle();

            $bySlug = Module::query()
                ->whereIn('slug', ['dashboard', 'account', 'users', 'companies', 'settings', 'rrhh', 'products', 'stocks'])
                ->get()
                ->keyBy('slug');

            foreach ([
                ['module' => 'settings', 'name' => 'Modules', 'slug' => 'modules', 'label' => ['es' => 'Módulos', 'en' => 'Modules', 'ca' => 'Mòduls']],
                ['module' => 'settings', 'name' => 'Functionalities', 'slug' => 'functionalities', 'label' => ['es' => 'Funcionalidades', 'en' => 'Functionalities', 'ca' => 'Funcionalitats'], 'status' => FunctionalityStatus::Inactive],
                ['module' => 'settings', 'name' => 'Module authorizations', 'slug' => 'company-module-authorizations', 'label' => ['es' => 'Autorización de módulos', 'en' => 'Module authorizations', 'ca' => 'Autorització de mòduls']],
                ['module' => 'settings', 'name' => 'Roles', 'slug' => 'roles', 'label' => ['es' => 'Roles', 'en' => 'Roles', 'ca' => 'Rols']],
                ['module' => 'settings', 'name' => 'Permissions', 'slug' => 'permissions', 'label' => ['es' => 'Permisos', 'en' => 'Permissions', 'ca' => 'Permisos']],
                ['module' => 'settings', 'name' => 'Countries', 'slug' => 'countries', 'label' => ['es' => 'Países', 'en' => 'Countries', 'ca' => 'Països']],
                ['module' => 'settings', 'name' => 'Currencies', 'slug' => 'currencies', 'label' => ['es' => 'Monedas', 'en' => 'Currencies', 'ca' => 'Monedes']],
                ['module' => 'settings', 'name' => 'Exchange rates', 'slug' => 'exchange-rates', 'label' => ['es' => 'Conversión monedas', 'en' => 'Currency conversion', 'ca' => 'Conversió de monedes']],
                ['module' => 'settings', 'name' => 'Banks', 'slug' => 'banks', 'label' => ['es' => 'Bancos', 'en' => 'Banks', 'ca' => 'Bancs']],
                ['module' => 'settings', 'name' => 'Units', 'slug' => 'units', 'label' => ['es' => 'Unidades', 'en' => 'Units', 'ca' => 'Unitats']],
                ['module' => 'settings', 'name' => 'Stock movements', 'slug' => 'stock-movements', 'label' => ['es' => 'Tipos de movimiento', 'en' => 'Stock movements', 'ca' => 'Tipus de moviment']],
                ['module' => 'settings', 'name' => 'Sectors', 'slug' => 'sectors', 'label' => ['es' => 'Sectores', 'en' => 'Sectors', 'ca' => 'Sectors']],
                ['module' => 'settings', 'name' => 'Payment methods', 'slug' => 'payment-methods', 'label' => ['es' => 'Métodos de pago', 'en' => 'Payment methods', 'ca' => 'Mètodes de pagament']],
                ['module' => 'settings', 'name' => 'Contents', 'slug' => 'contents', 'label' => ['es' => 'Contenidos', 'en' => 'Contents', 'ca' => 'Continguts']],
                ['module' => 'settings', 'name' => 'Accounts', 'slug' => 'accounts', 'label' => ['es' => 'Cuentas', 'en' => 'Accounts', 'ca' => 'Comptes']],
                ['module' => 'settings', 'name' => 'VAT types', 'slug' => 'vat-types', 'label' => ['es' => 'Tipos de IVA', 'en' => 'VAT types', 'ca' => 'Tipus d\'IVA']],
                ['module' => 'settings', 'name' => 'Accounting account types', 'slug' => 'accounting-account-types', 'label' => ['es' => 'Grupos contables', 'en' => 'Account groups', 'ca' => 'Grups comptables']],
                ['module' => 'companies', 'name' => 'Companies', 'slug' => 'companies', 'label' => ['es' => 'Mis empresas', 'en' => 'My companies', 'ca' => 'Les meves empreses']],
                ['module' => 'companies', 'name' => 'Delegations', 'slug' => 'delegations', 'label' => ['es' => 'Delegaciones', 'en' => 'Delegations', 'ca' => 'Delegacions']],
                ['module' => 'companies', 'name' => 'Company directory', 'slug' => 'company-directory', 'label' => ['es' => 'Directorio', 'en' => 'Directory', 'ca' => 'Directori']],
                ['module' => 'companies', 'name' => 'Workplaces', 'slug' => 'workplaces', 'label' => ['es' => 'Centros de trabajo', 'en' => 'Workplaces', 'ca' => 'Centres de treball']],
                ['module' => 'companies', 'name' => 'Worksites', 'slug' => 'worksites', 'label' => ['es' => 'Centros de coste', 'en' => 'Cost centers', 'ca' => 'Centres de cost']],
                ['module' => 'companies', 'name' => 'Customers', 'slug' => 'customers', 'label' => ['es' => 'Clientes', 'en' => 'Customers', 'ca' => 'Clients']],
                ['module' => 'companies', 'name' => 'Customer patterns', 'slug' => 'customer-patterns', 'label' => ['es' => 'Patrones de clientes', 'en' => 'Customer patterns', 'ca' => 'Patrons de clients']],
                ['module' => 'companies', 'name' => 'Providers', 'slug' => 'providers', 'label' => ['es' => 'Proveedores', 'en' => 'Providers', 'ca' => 'Proveïdors']],
                ['module' => 'companies', 'name' => 'Provider patterns', 'slug' => 'provider-patterns', 'label' => ['es' => 'Patrones de proveedores', 'en' => 'Provider patterns', 'ca' => 'Patrons de proveïdors']],
                ['module' => 'companies', 'name' => 'Company settings', 'slug' => 'company-settings', 'label' => ['es' => 'Configuración de la empresa', 'en' => 'Company settings', 'ca' => 'Configuració de l\'empresa']],
                ['module' => 'companies', 'name' => 'Company sectors', 'slug' => 'company-sectors', 'label' => ['es' => 'Sectores de empresa', 'en' => 'Company sectors', 'ca' => 'Sectors d\'empresa']],
                ['module' => 'account', 'name' => 'Company modules', 'slug' => 'company-modules', 'label' => ['es' => 'Mis módulos', 'en' => 'My modules', 'ca' => 'Els meus mòduls']],
                ['module' => 'users', 'name' => 'Company users', 'slug' => 'company-users', 'label' => ['es' => 'Usuarios empresa', 'en' => 'Company users', 'ca' => 'Usuaris empresa']],
                ['module' => 'users', 'name' => 'All users', 'slug' => 'all-users', 'label' => ['es' => 'Todos los usuarios', 'en' => 'All users', 'ca' => 'Tots els usuaris']],
                ['module' => 'users', 'name' => 'Company roles', 'slug' => 'company-roles', 'label' => ['es' => 'Roles de empresa', 'en' => 'Company roles', 'ca' => 'Rols d\'empresa']],
                ['module' => 'rrhh', 'name' => 'Contract types', 'slug' => 'contract-types', 'label' => ['es' => 'Tipos de contrato', 'en' => 'Contract types', 'ca' => 'Tipus de contracte']],
                ['module' => 'rrhh', 'name' => 'Employees', 'slug' => 'employees', 'label' => ['es' => 'Empleados', 'en' => 'Employees', 'ca' => 'Empleats']],
                ['module' => 'rrhh', 'name' => 'Calendars', 'slug' => 'calendars', 'label' => ['es' => 'Calendarios', 'en' => 'Calendars', 'ca' => 'Calendaris']],
                ['module' => 'rrhh', 'name' => 'Day types', 'slug' => 'day-types', 'label' => ['es' => 'Tipos de jornada', 'en' => 'Day types', 'ca' => 'Tipus de jornada']],
                ['module' => 'products', 'name' => 'Catalogue', 'slug' => 'catalogue', 'label' => ['es' => 'Catálogo', 'en' => 'Catalogue', 'ca' => 'Catàleg']],
                ['module' => 'products', 'name' => 'Tariffs', 'slug' => 'tariffs', 'label' => ['es' => 'Tarifas', 'en' => 'Tariffs', 'ca' => 'Tarifes']],
                ['module' => 'products', 'name' => 'Profit margins', 'slug' => 'profit-margins', 'label' => ['es' => 'Márgenes de beneficio', 'en' => 'Profit margins', 'ca' => 'Marges de benefici']],
                ['module' => 'stocks', 'name' => 'Stores', 'slug' => 'stores', 'label' => ['es' => 'Almacenes', 'en' => 'Stores', 'ca' => 'Magatzems']],
                ['module' => 'stocks', 'name' => 'Inventory', 'slug' => 'inventory', 'label' => ['es' => 'Inventario', 'en' => 'Inventory', 'ca' => 'Inventari']],
                ['module' => 'stocks', 'name' => 'Lots', 'slug' => 'lots', 'label' => ['es' => 'Lotes', 'en' => 'Lots', 'ca' => 'Lots']],
            ] as $item) {
                $module = $bySlug[$item['module']];
                $status = $item['status'] ?? FunctionalityStatus::Active;
                $existing = Functionality::query()->where('slug', $item['slug'])->first();

                if ($existing !== null) {
                    $existing->forceFill([
                        'module_id' => $module->id,
                        'label' => $item['label'],
                        'status' => $status,
                    ])->save();

                    continue;
                }

                app(CreateFunctionality::class)->handle([
                    'module_id' => $module->id,
                    'name' => $item['name'],
                    'slug' => $item['slug'],
                    'label' => $item['label'],
                    'status' => $status->value,
                ]);
            }

            // Re-run realign to reassign any leftovers + ensure profile.
            app(RealignMenuCatalog::class)->handle();

            // CreateCompany exige Account default Active (catálogo SaaS).
            if (! Account::query()->where('is_default', true)->where('status', AccountStatus::Active)->exists()) {
                $this->call(AccountsSeeder::class);
            }

            $company = Company::query()->where('slug', 'acme')->first()
                ?? Company::query()->where('slug', 'demo')->first();

            if ($company === null) {
                $company = app(CreateCompany::class)->handle([
                    'name' => 'ACME',
                    'slug' => 'acme',
                    'tradename' => 'ACME',
                    'nif' => '00000000A',
                    'status' => CompanyStatus::Active->value,
                    'logo' => null,
                ], $user);
            } else {
                $company->forceFill([
                    'name' => 'ACME',
                    'slug' => 'acme',
                    'tradename' => 'ACME',
                    'nif' => '00000000A',
                    'status' => CompanyStatus::Active,
                ])->save();

                app(EnsureCompanyDefaultRoles::class)->handle($company);

                if (! $user->companies()->where('companies.id', $company->id)->exists()) {
                    $user->companies()->attach($company->id);
                }

                app(AssignCompanyRole::class)->handle($user, $company, 'manager');
            }

            $basicModules = Module::query()
                ->whereIn('slug', ['dashboard', 'cuenta', 'usuarios', 'empresas', 'catalogue'])
                ->get();

            // Tuteladas (sin cuenta SaaS propia) no reciben roles tenant ni usuarios.
            Company::query()->whereNull('tutored_by_company_id')->each(function (Company $existing) use ($user, $basicModules): void {
                app(EnsureCompanyDefaultRoles::class)->handle($existing);

                $managerCandidate = $existing->users()->first() ?? $user;

                if (! $managerCandidate->companies()->where('companies.id', $existing->id)->exists()) {
                    $managerCandidate->companies()->attach($existing->id);
                }

                app(AssignCompanyRole::class)->handle($managerCandidate, $existing, 'manager');

                foreach ($basicModules as $module) {
                    // Basic: solo autorizar (siempre on; Enable solo acepta Optional).
                    app(AuthorizeModuleForCompany::class)->handle($existing, $module);
                }

                app(SyncManagerPermissionsForCompany::class)->handle($existing);
            });
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }
}
