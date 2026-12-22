<?php

use Illuminate\Support\Facades\Route;

/**
 * R-URL-01 — Prefijo /admin obligatorio para Functionalities del ERP.
 *
 * Toda ruta cargada desde routes/domains/{admin,catalog,hr,inventory}.php MUST
 * resolverse bajo URI `admin/...`. Login, legal, companies/select|switch,
 * onboarding y health quedan fuera. El shell dashboard también es /admin/dashboard.
 */
it('todas las rutas de domains admin/catalog/hr/inventory viven bajo /admin', function () {
    $violations = [];

    foreach (Route::getRoutes() as $route) {
        $name = (string) $route->getName();
        $uri = $route->uri();

        $isDomainNamed = $name === 'dashboard'
            || str_starts_with($name, 'admin.')
            || str_starts_with($name, 'products.')
            || str_starts_with($name, 'rrhh.')
            || str_starts_with($name, 'stocks.');

        if (! $isDomainNamed) {
            continue;
        }

        if ($uri !== 'admin' && ! str_starts_with($uri, 'admin/')) {
            $violations[] = ($name !== '' ? $name : '(unnamed)').' → '.$uri;
        }
    }

    expect($violations)->toBeEmpty(
        "Rutas de Functionality sin prefijo /admin:\n".implode("\n", $violations),
    );
});

it('dashboard autentificado vive en /admin/dashboard', function () {
    $route = Route::getRoutes()->getByName('dashboard');

    expect($route)->not->toBeNull()
        ->and($route->uri())->toBe('admin/dashboard');
});

it('bootstrap carga domains bajo prefix admin', function () {
    $bootstrap = (string) file_get_contents(base_path('bootstrap/app.php'));

    expect($bootstrap)->toContain("->prefix('admin')")
        ->and($bootstrap)->toContain('routes/domains/admin.php')
        ->and($bootstrap)->toContain('routes/domains/catalog.php')
        ->and($bootstrap)->toContain('routes/domains/hr.php')
        ->and($bootstrap)->toContain('routes/domains/inventory.php');

    // Cada group de domain debe ir precedido de prefix('admin') en el then.
    expect(substr_count($bootstrap, "->prefix('admin')"))->toBeGreaterThanOrEqual(4);
});
