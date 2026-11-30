<?php

it('RecordSummary expone título, badge e identifier y tone status', function () {
    $path = resource_path('js/Components/Records/RecordSummary.tsx');
    $source = file_get_contents($path);

    expect(file_exists($path))->toBeTrue()
        ->and($source)->toContain('titleKey')
        ->and($source)->toContain('identifier')
        ->and($source)->toContain("type RecordSummaryFieldTone = 'default' | 'muted' | 'status'")
        ->and($source)->toContain("status: 'font-medium text-amber-700'")
        ->and($source)->toContain('data-testid="record-summary"')
        ->and($source)->toContain('data-testid="record-summary-identifier"')
        ->and($source)->toContain('Trans')
        ->and($source)->toContain('underline underline-offset-2')
        ->and($source)->toContain('highlightName')
        ->and($source)->toContain("replace(/<\\/?name>/gi, '')")
        ->and($source)->not->toContain(') : ('.PHP_EOL.'                        t(titleKey, titleParams)')
        ->and($source)->not->toContain('totales')
        ->and($source)->not->toContain('Pencil');
});

it('títulos Edit i18n marcan <name> y Roles montan RecordSummary', function () {
    foreach (['es', 'en', 'ca'] as $locale) {
        $json = json_decode((string) file_get_contents(lang_path("{$locale}.json")), true);

        expect($json['edicion_producto'])->toContain('<name>{{name}}</name>')
            ->and($json['empresa_editar'])->toContain('<name>{{name}}</name>')
            ->and($json['delegacion_editar'])->toContain('<name>{{name}}</name>')
            ->and($json['edicion_rol'])->toContain('<name>{{name}}</name>')
            ->and($json['edicion_rol_empresa'])->toContain('<name>{{name}}</name>');
    }

    $roleForm = (string) file_get_contents(resource_path('js/Pages/Admin/Roles/components/RoleForm.tsx'));
    $companyRoleForm = (string) file_get_contents(
        resource_path('js/Pages/Admin/CompanyRoles/components/CompanyRoleForm.tsx'),
    );

    expect($roleForm)->toContain('RecordSummary')
        ->and($roleForm)->toContain('edicion_rol')
        ->and($companyRoleForm)->toContain('RecordSummary')
        ->and($companyRoleForm)->toContain('edicion_rol_empresa');
});

it('auditRecordSummaryFields cubre created/updated at/by con labelKeys i18n', function () {
    $path = resource_path('js/lib/recordSummary.ts');
    $source = file_get_contents($path);

    expect(file_exists($path))->toBeTrue()
        ->and($source)->toContain('export function auditRecordSummaryFields')
        ->and($source)->toContain("labelKey: 'creado'")
        ->and($source)->toContain("labelKey: 'autor'")
        ->and($source)->toContain("labelKey: 'actualizado'")
        ->and($source)->toContain("labelKey: 'actualizado_por'");
});

it('claves i18n de auditoría existen en es/en/ca', function () {
    foreach (['es', 'en', 'ca'] as $locale) {
        $json = json_decode((string) file_get_contents(lang_path("{$locale}.json")), true);

        expect($json)->toHaveKeys(['creado', 'autor', 'actualizado', 'actualizado_por']);
    }
});
