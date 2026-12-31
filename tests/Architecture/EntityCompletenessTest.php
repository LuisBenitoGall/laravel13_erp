<?php

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

it('pasa con conjunto vacío de modelos de dominio o solo catálogos/tenant shell', function () {
    $base = app_path('Domains');
    $files = (new Filesystem)->exists($base)
        ? collect((new Filesystem)->allFiles($base))
            ->filter(fn ($f) => preg_match('#[\\\\/]Models[\\\\/][^\\\\/]+\.php$#', $f->getPathname()))
            ->reject(fn ($f) => str_contains($f->getPathname(), 'Admin'.DIRECTORY_SEPARATOR.'Models'))
            // HR: dominio de negocio con artefactos completos (validado en el test de abajo).
            ->reject(fn ($f) => str_contains($f->getPathname(), 'HR'.DIRECTORY_SEPARATOR.'Models'))
        : collect();

    expect($files)->toBeEmpty();
});

it('señala artefactos ausentes cuando hay un modelo incompleto', function () {
    $fs = new Filesystem;
    $domain = 'ScratchAudit';
    $entity = 'Widget';
    $modelPath = app_path("Domains/{$domain}/Models/{$entity}.php");

    $fs->ensureDirectoryExists(dirname($modelPath));
    $fs->put($modelPath, "<?php\nnamespace App\\Domains\\{$domain}\\Models;\nclass {$entity} extends \\Illuminate\\Database\\Eloquent\\Model {}\n");

    try {
        $missing = [];
        foreach ([
            'Policy' => app_path("Domains/{$domain}/Policies/{$entity}Policy.php"),
            'Factory' => database_path("factories/{$entity}Factory.php"),
            'Controller' => app_path("Domains/{$domain}/Http/Controllers/{$entity}Controller.php"),
        ] as $label => $path) {
            if (! $fs->exists($path)) {
                $missing[] = $path;
            }
        }

        expect($missing)->not->toBeEmpty()
            ->and($missing[0])->toContain('Policy');
    } finally {
        $fs->deleteDirectory(app_path("Domains/{$domain}"));
    }
});

/**
 * Backstop CI: recorre app/Domains Models y exige artefactos Siempre.
 */
it('EntityCompleteness: todos los modelos de dominio tienen artefactos Siempre', function () {
    $fs = new Filesystem;
    $base = app_path('Domains');

    if (! $fs->isDirectory($base)) {
        expect(true)->toBeTrue();

        return;
    }

    $failures = [];

    foreach ($fs->allFiles($base) as $file) {
        if (! preg_match('#[\\\\/]Models[\\\\/]([^\\\\/]+)\.php$#', $file->getPathname(), $m)) {
            continue;
        }

        $relative = Str::after($file->getPathname(), $base.DIRECTORY_SEPARATOR);
        $parts = preg_split('#[\\\\/]#', $relative) ?: [];
        $domain = $parts[0];
        $entity = $m[1];

        // Infra no-CRUD Siempre: pivotes de capas; Spatie Role (CRUD = PlatformRole*).
        if (in_array($entity, ['CompanyModule', 'CompanyModuleAuthorization', 'Role'], true)) {
            continue;
        }

        // Consolidado producto × almacén sin pantalla (c2026-12-24-inventory-stock-entry D6).
        if ($domain === 'Inventory' && $entity === 'StockTotal') {
            $required = [
                database_path('factories/StockTotalFactory.php'),
                base_path('tests/Feature/Inventory/StockEntryTest.php'),
            ];

            foreach ($required as $path) {
                if (! $fs->exists($path)) {
                    $failures[] = $path;
                }
            }

            continue;
        }

        // CRUD Lotes sin Edit/Update (c2026-12-30-inventory-lots-crud D1).
        if ($domain === 'Inventory' && $entity === 'Lot') {
            $required = [
                app_path('Domains/Inventory/Policies/LotPolicy.php'),
                database_path('factories/LotFactory.php'),
                app_path('Domains/Inventory/Http/Requests/StoreLotRequest.php'),
                app_path('Domains/Inventory/Http/Requests/LotTableRequest.php'),
                app_path('Domains/Inventory/Http/Resources/LotResource.php'),
                app_path('Domains/Inventory/Http/Controllers/LotController.php'),
                base_path('tests/Feature/Inventory/LotTest.php'),
                base_path('tests/Feature/Inventory/LotCrudTest.php'),
                resource_path('js/types/inventory.d.ts'),
                resource_path('js/Pages/Inventory/Lots/Index.tsx'),
                resource_path('js/Pages/Inventory/Lots/Create.tsx'),
            ];

            foreach ($required as $path) {
                if (! $fs->exists($path)) {
                    $failures[] = $path;
                }
            }

            continue;
        }

        // Kardex persistible sin HTTP/UI en este corte (c2026-12-23-inventory-stock-kardex).
        if ($domain === 'Inventory' && $entity === 'Stock') {
            $required = [
                database_path('factories/StockFactory.php'),
                base_path('tests/Feature/Inventory/StockTest.php'),
                app_path('Domains/Inventory/Policies/StockPolicy.php'),
                app_path('Domains/Inventory/Http/Controllers/InventoryController.php'),
                base_path('tests/Feature/Inventory/InventoryTest.php'),
                resource_path('js/Pages/Inventory/Inventory/Index.tsx'),
                resource_path('js/Pages/Inventory/Inventory/Show.tsx'),
            ];

            foreach ($required as $path) {
                if (! $fs->exists($path)) {
                    $failures[] = $path;
                }
            }

            continue;
        }

        // Opción A (numbering-patterns-products): model Admin NumberingPattern;
        // HTTP/UI/tests viven en Catalog como ProductPattern* (doc_type=product).
        if ($domain === 'Admin' && $entity === 'NumberingPattern') {
            $required = [
                app_path('Domains/Admin/Policies/NumberingPatternPolicy.php'),
                database_path('factories/NumberingPatternFactory.php'),
                app_path('Domains/Catalog/Http/Requests/StoreProductPatternRequest.php'),
                app_path('Domains/Catalog/Http/Requests/UpdateProductPatternRequest.php'),
                app_path('Domains/Catalog/Http/Requests/ProductPatternTableRequest.php'),
                app_path('Domains/Catalog/Http/Resources/ProductPatternResource.php'),
                app_path('Domains/Catalog/Http/Controllers/ProductPatternController.php'),
                base_path('tests/Feature/Catalog/ProductPatternTest.php'),
                resource_path('js/types/catalog.d.ts'),
                resource_path('js/Pages/Catalog/ProductPatterns/Index.tsx'),
            ];

            foreach ($required as $path) {
                if (! $fs->exists($path)) {
                    $failures[] = $path;
                }
            }

            continue;
        }

        $entityPlural = Str::pluralStudly($entity);
        $domainSnake = Str::snake($domain);

        $required = [
            app_path("Domains/{$domain}/Policies/{$entity}Policy.php"),
            database_path("factories/{$entity}Factory.php"),
            app_path("Domains/{$domain}/Http/Requests/Store{$entity}Request.php"),
            app_path("Domains/{$domain}/Http/Requests/Update{$entity}Request.php"),
            app_path("Domains/{$domain}/Http/Resources/{$entity}Resource.php"),
            app_path("Domains/{$domain}/Http/Controllers/{$entity}Controller.php"),
            base_path("tests/Feature/{$domain}/{$entity}Test.php"),
            resource_path("js/types/{$domainSnake}.d.ts"),
        ];

        // CRUD anidado sin Index genérico: Functionality (Module Edit), WorksiteLocation (tab Direcciones del Edit Worksite), StoreZone (tab Zonas del Edit almacén), StoreBin (página nested de huecos), Premium nested en Edit tarifa/margen.
        if (! in_array($entity, ['Functionality', 'WorksiteLocation', 'StoreZone', 'StoreBin', 'TariffProductExclusion', 'ProfitMarginProductExclusion'], true)) {
            $required[] = resource_path("js/Pages/{$domain}/{$entityPlural}/Index.tsx");
        }

        // D4: tab Premium = tabla de detalle, no ServerTable; no exigir *TableRequest.
        if (! in_array($entity, ['TariffProductExclusion', 'ProfitMarginProductExclusion'], true)) {
            $required[] = app_path("Domains/{$domain}/Http/Requests/{$entity}TableRequest.php");
        }

        // StoreBin: nested HTTP sin PUT de código (D6); página en Inventory/Stores/Bins.
        if ($domain === 'Inventory' && $entity === 'StoreBin') {
            $required = array_values(array_filter(
                $required,
                fn (string $path): bool => ! str_ends_with($path, 'UpdateStoreBinRequest.php'),
            ));
            $required[] = resource_path('js/Pages/Inventory/Stores/Bins/Index.tsx');
        }

        foreach ($required as $path) {
            if (! $fs->exists($path)) {
                $failures[] = $path;
            }
        }
    }

    expect($failures)->toBeEmpty('Artefactos ausentes: '.implode(', ', $failures));
});
