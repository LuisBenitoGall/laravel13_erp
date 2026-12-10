<?php

use Illuminate\Support\Facades\Process;

it('resolvePageHelpCode deriva tariffs index/create/edit, override y null', function () {
    $runner = base_path('tests/Frontend/resolvePageHelpCode.cases.ts');

    expect(file_exists($runner))->toBeTrue();

    $result = Process::path(base_path())
        ->run(['node', '--experimental-strip-types', $runner]);

    expect($result->successful())
        ->toBeTrue("stdout:\n{$result->output()}\nstderr:\n{$result->errorOutput()}");
});

it('PageBreadcrumb monta HelpTip con code derivado y acepta helpCode', function () {
    $source = (string) file_get_contents(resource_path('js/Components/PageBreadcrumb.tsx'));

    expect($source)->toContain('resolvePageHelpCode')
        ->and($source)->toContain('HelpTip')
        ->and($source)->toContain('helpCode?')
        ->and($source)->toContain('inline-flex items-center gap-2')
        ->and($source)->toContain('resolvedHelpCode');
});

it('Tariffs Index/Create/Edit usan breadcrumb derivable sin HelpTip JSX propio', function () {
    $index = (string) file_get_contents(resource_path('js/Pages/Catalog/Tariffs/Index.tsx'));
    $create = (string) file_get_contents(resource_path('js/Pages/Catalog/Tariffs/Create.tsx'));
    $edit = (string) file_get_contents(resource_path('js/Pages/Catalog/Tariffs/Edit.tsx'));

    expect($index)->toContain("optionHref: '/admin/products/tariffs'")
        ->and($index)->toContain("suboptionKey: 'dashboard'")
        ->and($index)->not->toContain('<HelpTip')
        ->and($create)->toContain("optionHref: '/admin/products/tariffs'")
        ->and($create)->toContain("suboptionKey: 'tarifa_nueva'")
        ->and($create)->not->toContain('<HelpTip')
        ->and($edit)->toContain("optionHref: '/admin/products/tariffs'")
        ->and($edit)->toContain("suboptionKey: 'editar'")
        ->and($edit)->not->toContain('<HelpTip');
});

it('HelpTip sigue silenciando codes ausentes (sin icono si no hay tip)', function () {
    $source = (string) file_get_contents(resource_path('js/Components/HelpTip.tsx'));

    expect($source)->toContain('help_tips')
        ->and($source)->toContain('return null');
});
