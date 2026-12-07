<?php

/**
 * R-URL-01 — endpoints <ServerTable> deben vivir bajo /admin.
 * Evita regresar a /settings/.../table sin el segmento administrativo.
 */
it('todos los endpoint de ServerTable en Pages usan /admin', function () {
    $root = resource_path('js/Pages');
    $violations = [];

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
    );

    /** @var SplFileInfo $file */
    foreach ($iterator as $file) {
        if (! $file->isFile() || $file->getExtension() !== 'tsx') {
            continue;
        }

        $contents = (string) file_get_contents($file->getPathname());

        if (! str_contains($contents, 'endpoint=')) {
            continue;
        }

        if (preg_match_all('/endpoint=\{?[`\'"]([^`\'"]+)[`\'"]/', $contents, $matches) === false) {
            continue;
        }

        foreach ($matches[1] as $endpoint) {
            // Templates dinámicos: `${base}/table` — comprobar que base ya es /admin...
            if (str_starts_with($endpoint, '${')) {
                continue;
            }

            if (! str_starts_with($endpoint, '/admin/') && $endpoint !== '/admin') {
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen(base_path()) + 1));
                $violations[] = "{$relative} → {$endpoint}";
            }
        }
    }

    expect($violations)->toBeEmpty(
        "ServerTable endpoints sin /admin:\n".implode("\n", $violations),
    );
});
