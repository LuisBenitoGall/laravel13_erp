<?php

namespace App\Providers;

use App\Domains\Admin\Enums\NumberingDocType;
use App\Domains\Admin\Models\Account;
use App\Domains\Admin\Models\AccountingAccountType;
use App\Domains\Admin\Models\Bank;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CompanyAccount;
use App\Domains\Admin\Models\Content;
use App\Domains\Admin\Models\Country;
use App\Domains\Admin\Models\Currency;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\ExchangeRate;
use App\Domains\Admin\Models\Functionality;
use App\Domains\Admin\Models\MediaAsset;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Note;
use App\Domains\Admin\Models\NumberingPattern;
use App\Domains\Admin\Models\PaymentMethod;
use App\Domains\Admin\Models\Preference;
use App\Domains\Admin\Models\Province;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Models\Sector;
use App\Domains\Admin\Models\StockMovement;
use App\Domains\Admin\Models\TableFilterPreset;
use App\Domains\Admin\Models\Town;
use App\Domains\Admin\Models\Unit;
use App\Domains\Admin\Models\VatType;
use App\Domains\Admin\Models\Workplace;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteLocation;
use App\Domains\Admin\Policies\AccountingAccountTypePolicy;
use App\Domains\Admin\Policies\AccountPolicy;
use App\Domains\Admin\Policies\AllUserPolicy;
use App\Domains\Admin\Policies\BankPolicy;
use App\Domains\Admin\Policies\CompanyAccountPolicy;
use App\Domains\Admin\Policies\CompanyDirectoryPolicy;
use App\Domains\Admin\Policies\CompanyPolicy;
use App\Domains\Admin\Policies\CompanyRolePolicy;
use App\Domains\Admin\Policies\CompanySettingsPolicy;
use App\Domains\Admin\Policies\CompanyUserPolicy;
use App\Domains\Admin\Policies\ContentPolicy;
use App\Domains\Admin\Policies\CountryPolicy;
use App\Domains\Admin\Policies\CurrencyPolicy;
use App\Domains\Admin\Policies\CustomerProviderPolicy;
use App\Domains\Admin\Policies\DelegationPolicy;
use App\Domains\Admin\Policies\ExchangeRatePolicy;
use App\Domains\Admin\Policies\FunctionalityPolicy;
use App\Domains\Admin\Policies\MediaAssetPolicy;
use App\Domains\Admin\Policies\ModulePolicy;
use App\Domains\Admin\Policies\NotePolicy;
use App\Domains\Admin\Policies\NumberingPatternPolicy;
use App\Domains\Admin\Policies\PaymentMethodPolicy;
use App\Domains\Admin\Policies\PermissionPolicy;
use App\Domains\Admin\Policies\PhonePolicy;
use App\Domains\Admin\Policies\PlatformRolePolicy;
use App\Domains\Admin\Policies\PreferencePolicy;
use App\Domains\Admin\Policies\ProvincePolicy;
use App\Domains\Admin\Policies\SectorPolicy;
use App\Domains\Admin\Policies\StockMovementPolicy;
use App\Domains\Admin\Policies\TableFilterPresetPolicy;
use App\Domains\Admin\Policies\TownPolicy;
use App\Domains\Admin\Policies\UnitPolicy;
use App\Domains\Admin\Policies\UserCompanyPolicy;
use App\Domains\Admin\Policies\UserDocPolicy;
use App\Domains\Admin\Policies\UserEmailPolicy;
use App\Domains\Admin\Policies\UserImagePolicy;
use App\Domains\Admin\Policies\VatTypePolicy;
use App\Domains\Admin\Policies\WorkplacePolicy;
use App\Domains\Admin\Policies\WorksiteLocationPolicy;
use App\Domains\Admin\Policies\WorksitePolicy;
use App\Domains\Admin\Services\CompanyModuleActivationChecker;
use App\Domains\Calendar\Models\DayType;
use App\Domains\Calendar\Models\WorkCalendar;
use App\Domains\Calendar\Policies\DayTypePolicy;
use App\Domains\Calendar\Policies\WorkCalendarPolicy;
use App\Domains\Catalog\Models\Category;
use App\Domains\Catalog\Models\Family;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductDoc;
use App\Domains\Catalog\Models\ProductImage;
use App\Domains\Catalog\Models\ProfitMargin;
use App\Domains\Catalog\Models\ProfitMarginProductExclusion;
use App\Domains\Catalog\Models\Tag;
use App\Domains\Catalog\Models\Tariff;
use App\Domains\Catalog\Models\TariffProductExclusion;
use App\Domains\Catalog\Policies\CategoryPolicy;
use App\Domains\Catalog\Policies\FamilyPolicy;
use App\Domains\Catalog\Policies\ProductDocPolicy;
use App\Domains\Catalog\Policies\ProductImagePolicy;
use App\Domains\Catalog\Policies\ProductPolicy;
use App\Domains\Catalog\Policies\ProfitMarginPolicy;
use App\Domains\Catalog\Policies\ProfitMarginProductExclusionPolicy;
use App\Domains\Catalog\Policies\TagPolicy;
use App\Domains\Catalog\Policies\TariffPolicy;
use App\Domains\Catalog\Policies\TariffProductExclusionPolicy;
use App\Domains\HR\Models\ContractType;
use App\Domains\HR\Models\Employee;
use App\Domains\HR\Policies\ContractTypePolicy;
use App\Domains\HR\Policies\EmployeePolicy;
use App\Domains\Inventory\Models\Lot;
use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Models\StoreZone;
use App\Domains\Inventory\Policies\LotPolicy;
use App\Domains\Inventory\Policies\StockPolicy;
use App\Domains\Inventory\Policies\StoreBinPolicy;
use App\Domains\Inventory\Policies\StorePolicy;
use App\Domains\Inventory\Policies\StoreZonePolicy;
use App\Models\Phone;
use App\Models\UserCompany;
use App\Models\UserDoc;
use App\Models\UserEmail;
use App\Models\UserImage;
use App\Support\Modules\ModuleActivationChecker;
use App\Support\Table\TableBuilder;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Permission;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CurrentCompany::class);
        $this->app->bind(ModuleActivationChecker::class, CompanyModuleActivationChecker::class);
        $this->app->bind(TableBuilder::class);
    }

    public function boot(): void
    {
        // Package default is resources/js/pages. This app resolves pages from
        // resources/js/Pages (resources/js/app.tsx). Linux does not equate them,
        // so assertInertia cannot see the component files in CI.
        config([
            'inertia.pages.paths' => [
                resource_path('js/Pages'),
            ],
        ]);

        Gate::policy(Module::class, ModulePolicy::class);
        Gate::policy(Country::class, CountryPolicy::class);
        Gate::policy(Currency::class, CurrencyPolicy::class);
        Gate::policy(ExchangeRate::class, ExchangeRatePolicy::class);
        Gate::policy(Bank::class, BankPolicy::class);
        Gate::policy(Unit::class, UnitPolicy::class);
        Gate::policy(StockMovement::class, StockMovementPolicy::class);
        Gate::policy(Account::class, AccountPolicy::class);
        Gate::policy(CompanyAccount::class, CompanyAccountPolicy::class);
        Gate::policy(Sector::class, SectorPolicy::class);
        Gate::policy(PaymentMethod::class, PaymentMethodPolicy::class);
        Gate::policy(VatType::class, VatTypePolicy::class);
        Gate::policy(AccountingAccountType::class, AccountingAccountTypePolicy::class);
        Gate::policy(Province::class, ProvincePolicy::class);
        Gate::policy(Town::class, TownPolicy::class);
        Gate::policy(Functionality::class, FunctionalityPolicy::class);
        Gate::policy(Permission::class, PermissionPolicy::class);
        Gate::policy(Role::class, PlatformRolePolicy::class);
        Gate::policy(Company::class, CompanyPolicy::class);
        Gate::policy(Workplace::class, WorkplacePolicy::class);
        Gate::policy(CustomerProvider::class, CustomerProviderPolicy::class);
        Gate::policy(Worksite::class, WorksitePolicy::class);
        Gate::policy(WorksiteLocation::class, WorksiteLocationPolicy::class);
        Gate::policy(NumberingPattern::class, NumberingPatternPolicy::class);
        Gate::policy(ContractType::class, ContractTypePolicy::class);
        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(DayType::class, DayTypePolicy::class);
        Gate::policy(WorkCalendar::class, WorkCalendarPolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(ProductImage::class, ProductImagePolicy::class);
        Gate::policy(ProductDoc::class, ProductDocPolicy::class);
        Gate::policy(Family::class, FamilyPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Tag::class, TagPolicy::class);
        Gate::policy(Tariff::class, TariffPolicy::class);
        Gate::policy(Lot::class, LotPolicy::class);
        Gate::policy(Stock::class, StockPolicy::class);
        Gate::policy(Store::class, StorePolicy::class);
        Gate::policy(StoreZone::class, StoreZonePolicy::class);
        Gate::policy(StoreBin::class, StoreBinPolicy::class);
        Gate::policy(ProfitMargin::class, ProfitMarginPolicy::class);
        Gate::policy(TariffProductExclusion::class, TariffProductExclusionPolicy::class);
        Gate::policy(ProfitMarginProductExclusion::class, ProfitMarginProductExclusionPolicy::class);
        Gate::policy(Note::class, NotePolicy::class);
        Gate::policy(Content::class, ContentPolicy::class);
        Gate::policy(MediaAsset::class, MediaAssetPolicy::class);
        Gate::policy(Preference::class, PreferencePolicy::class);
        Gate::policy(TableFilterPreset::class, TableFilterPresetPolicy::class);
        Gate::policy(UserEmail::class, UserEmailPolicy::class);
        Gate::policy(Phone::class, PhonePolicy::class);
        Gate::policy(UserImage::class, UserImagePolicy::class);
        Gate::policy(UserDoc::class, UserDocPolicy::class);
        Gate::policy(UserCompany::class, UserCompanyPolicy::class);

        Gate::define('viewAnyCompanyRole', [CompanyRolePolicy::class, 'viewAny']);
        Gate::define('viewCompanyRole', [CompanyRolePolicy::class, 'view']);
        Gate::define('createCompanyRole', [CompanyRolePolicy::class, 'create']);
        Gate::define('updateCompanyRole', [CompanyRolePolicy::class, 'update']);
        Gate::define('deleteCompanyRole', [CompanyRolePolicy::class, 'delete']);

        Gate::define('viewAnyDelegation', [DelegationPolicy::class, 'viewAny']);
        Gate::define('createDelegation', [DelegationPolicy::class, 'create']);
        Gate::define('updateDelegation', [DelegationPolicy::class, 'update']);
        Gate::define('deleteDelegation', [DelegationPolicy::class, 'delete']);

        Gate::define('viewAnyAllUser', [AllUserPolicy::class, 'viewAny']);
        Gate::define('viewAnyCompanyDirectory', [CompanyDirectoryPolicy::class, 'viewAny']);
        Gate::define('viewCompanyDirectory', [CompanyDirectoryPolicy::class, 'view']);
        Gate::define('viewAnyCompanySettings', [CompanySettingsPolicy::class, 'viewAny']);
        Gate::define('updateCompanySettings', [CompanySettingsPolicy::class, 'update']);
        Gate::define('viewAnyCompanyUser', [CompanyUserPolicy::class, 'viewAny']);
        Gate::define('viewCompanyUser', [CompanyUserPolicy::class, 'view']);
        Gate::define('createCompanyUser', [CompanyUserPolicy::class, 'create']);
        Gate::define('updateCompanyUser', [CompanyUserPolicy::class, 'update']);
        Gate::define('deleteCompanyUser', [CompanyUserPolicy::class, 'delete']);

        Route::bind('role', function (string $value): Role {
            return Role::query()->platformManaged()->whereKey($value)->firstOrFail();
        });

        Route::bind('productPattern', function (string $value): NumberingPattern {
            return NumberingPattern::query()
                ->ofDocType(NumberingDocType::Product)
                ->whereKey($value)
                ->firstOrFail();
        });

        Route::bind('customerPattern', function (string $value): NumberingPattern {
            return NumberingPattern::query()
                ->ofDocType(NumberingDocType::Customer)
                ->whereKey($value)
                ->firstOrFail();
        });

        Route::bind('providerPattern', function (string $value): NumberingPattern {
            return NumberingPattern::query()
                ->ofDocType(NumberingDocType::Provider)
                ->whereKey($value)
                ->firstOrFail();
        });

        Route::bind('companyRole', function (string $value): Role {
            $companyId = app(CurrentCompany::class)->id();
            abort_if($companyId === null, 404);

            return Role::query()
                ->forCompany($companyId)
                ->whereKey($value)
                ->firstOrFail();
        });

        // Super Admin bypass (R-AUT-03). Con Teams, el rol tiene company_id NULL;
        // setPermissionsTeamId(null) + unset relations evita cache de roles del team tenant.
        // Tras restaurar el team hay que volver a vaciar relations: si no, el hasRole
        // bajo team null deja roles=[] cacheados y Spatie niega permisos vía rol (manager).
        Gate::before(function ($user, string $ability) {
            if (! method_exists($user, 'hasRole')) {
                return null;
            }

            $previousTeamId = getPermissionsTeamId();
            setPermissionsTeamId(null);

            try {
                if (method_exists($user, 'unsetRelation')) {
                    $user->unsetRelation('roles');
                    $user->unsetRelation('permissions');
                }

                if ($user->hasRole('Super Admin')) {
                    return true;
                }
            } finally {
                setPermissionsTeamId($previousTeamId);

                if (method_exists($user, 'unsetRelation')) {
                    $user->unsetRelation('roles');
                    $user->unsetRelation('permissions');
                }
            }

            return null;
        });
    }
}
