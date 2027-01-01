<?php

use Illuminate\Support\Facades\File;

it('declara el contrato opt-in nestedRows y deja plano el listado sin la prop', function () {
    $source = (string) file_get_contents(resource_path('js/Components/Table/ServerTable.tsx'));
    $modules = (string) file_get_contents(resource_path('js/Pages/Admin/Modules/Index.tsx'));
    $normalized = (string) preg_replace('/\s+/', ' ', $source);

    expect($source)->toContain('nestedRows?: NestedRowsConfig<T, U>')
        ->and($source)->toContain('load: (row: T) => Promise<U[]>')
        ->and($source)->toContain('columns: ColumnDef[]')
        ->and($source)->toContain('rowActions?: (nested: U, parent: T) => Array<RowAction<U> | false>')
        ->and($source)->toContain('emptyLabelKey: string')
        ->and($source)->toContain('expandLabelKey: string')
        ->and($source)->toContain('accordion?: boolean')
        ->and($source)->toContain('reloadNonce?: number')
        ->and(substr_count($source, 'reloadNonce?: number'))->toBeGreaterThanOrEqual(2)
        ->and($source)->toContain('nestedRowsEnabled = nestedRows !== undefined')
        ->and($source)->toContain('if (rowActions || nestedRowsEnabled)')
        ->and($normalized)->toContain("if (nestedRowsEnabled && nestedExpandLabelKey !== '')")
        ->and($source)->toContain('const accordion = config.accordion !== false')
        ->and($source)->toContain('t(config.emptyLabelKey)')
        ->and($source)->toContain('t(nestedExpandLabelKey)')
        ->and($modules)->not->toContain('nestedRows');
});

it('usa Nested Tables de Tabulator y no Data Tree ni un segundo ServerTable', function () {
    $source = (string) file_get_contents(resource_path('js/Components/Table/ServerTable.tsx'));
    $index = (string) file_get_contents(resource_path('js/Pages/Inventory/Lots/Index.tsx'));
    $normalized = (string) preg_replace('/\s+/', ' ', $source);

    expect($source)->toContain('rowFormatter:')
        ->and($source)->toContain('new Tabulator(')
        ->and($source)->toContain('tabulator-nested-holder')
        ->and($source)->toContain('row.getElement()')
        ->and($normalized)->toContain('rowFormatter: nestedRowsRef.current ? (row: RowComponent) => { formatNestedRowRef.current(row); } : undefined')
        ->and($normalized)->toContain('el.appendChild(holder);')
        ->and($normalized)->toContain('nestedColumnDefinitions(config.columns)')
        ->and($source)->not->toContain('dataTree')
        ->and($index)->not->toContain('dataTree')
        ->and($index)->not->toContain('tabulator-tables')
        ->and($index)->not->toContain('new Tabulator')
        ->and(substr_count($index, '<ServerTable'))->toBe(1);
});

it('monta la hija con datos locales langs locale y sin paginacion ni toolbar', function () {
    $source = (string) file_get_contents(resource_path('js/Components/Table/ServerTable.tsx'));
    $optionsStart = strpos($source, 'function buildNestedTabulatorOptions');
    $optionsEnd = strpos($source, 'function buildTabulatorLang');
    $columnsStart = strpos($source, 'function nestedColumnDefinitions');
    $nestedOptions = substr($source, (int) $optionsStart, (int) $optionsEnd - (int) $optionsStart);
    $nestedColumns = substr($source, (int) $columnsStart, (int) $optionsStart - (int) $columnsStart);
    $normalized = (string) preg_replace('/\s+/', ' ', $source);

    expect($nestedOptions)->toContain('data,')
        ->and($nestedOptions)->toContain('columns,')
        ->and($nestedOptions)->toContain('layout: \'fitColumns\'')
        ->and($nestedOptions)->toContain('langs')
        ->and($nestedOptions)->toContain('locale: true')
        ->and($nestedOptions)->not->toContain('ajaxURL')
        ->and($nestedOptions)->not->toContain('pagination')
        ->and($nestedOptions)->not->toContain('persistKey')
        ->and($nestedOptions)->not->toContain('dataTree')
        ->and($nestedOptions)->not->toContain('headerFilter')
        ->and($nestedOptions)->not->toContain('toolbar')
        ->and($nestedOptions)->not->toContain('export')
        ->and($nestedOptions)->not->toContain('massAction')
        ->and($nestedColumns)->toContain('headerSort: false')
        ->and($nestedColumns)->not->toContain('headerFilter')
        ->and($normalized)->toContain('buildNestedTabulatorOptions(data, nestedColumns, buildTabulatorLang(t))')
        ->and($source)->toContain('buildTabulatorLang(t)')
        ->and($source)->toContain('destroyNestedTable')
        ->and($source)->toContain('nestedTableRef.current.destroy()')
        ->and($normalized)->toContain('if (nestedMountedRowIdRef.current === rowId) { destroyNestedTable(); }')
        ->and($normalized)->toContain('return () => { destroyNestedTable(); table.destroy(); tableRef.current = null; };')
        ->and($source)->toContain('syncTabulatorHolderHeight')
        ->and($source)->toContain('scheduleNestedHolderSync')
        ->and($source)->toContain("nestedTableRef.current.on('tableBuilt'")
        ->and($source)->toContain('row.normalizeHeight()')
        ->and($source)->toContain('row.reformat()');
});

it('inyecta chevron accesible stopPropagation y ancho con slot extra', function () {
    $source = (string) file_get_contents(resource_path('js/Components/Table/ServerTable.tsx'));
    $index = (string) file_get_contents(resource_path('js/Pages/Inventory/Lots/Index.tsx'));
    $normalized = (string) preg_replace('/\s+/', ' ', $source);

    expect($source)->toContain('ChevronRight')
        ->and($source)->toContain('ChevronDown')
        ->and($normalized)->toContain('createElement(expanded ? ChevronDown : ChevronRight, {')
        ->and($source)->toContain('chevronBtn.title = expandLabel')
        ->and($source)->toContain("chevronBtn.setAttribute('aria-label', expandLabel)")
        ->and($source)->toContain("chevronBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false')")
        ->and($normalized)->toContain('event.stopPropagation(); toggleNestedRef.current(rowData, cell.getRow());')
        ->and($source)->toContain('event.stopPropagation()')
        ->and($source)->toContain('slotsPadre')
        ->and($source)->toContain('slotsPadre + nestedSlot')
        ->and($source)->toContain('actionsColumnWidth(resolvedActionSlots)')
        ->and($source)->not->toContain('rowClick')
        ->and($index)->not->toContain("id: 'expand'")
        ->and($index)->not->toContain('rowActions={')
        ->and($index)->toContain('actionsColumnSlots={1}');
});

it('renderiza acciones hijas con RowAction danger y confirm opcional', function () {
    $source = (string) file_get_contents(resource_path('js/Components/Table/ServerTable.tsx'));
    $start = strpos($source, 'const renderNestedActions');
    $end = strpos($source, 'const formatNestedRow');

    expect($start)->not->toBeFalse()
        ->and($end)->not->toBeFalse();

    $slice = substr($source, (int) $start, (int) $end - (int) $start);

    expect($slice)->toContain('config?.rowActions?.(nested, parent)')
        ->and($slice)->toContain('action.variant === \'danger\'')
        ->and($slice)->toContain('tabulator-actions-btn-danger')
        ->and($slice)->toContain('actionIconHtml(action)')
        ->and($slice)->toContain('event.stopPropagation()')
        ->and($slice)->toContain('if (action.confirm)')
        ->and($slice)->toContain('setPendingDelete({')
        ->and($slice)->toContain('titleKey')
        ->and($slice)->toContain('descriptionKey');
});

it('cierra el acordeon por consulta y no por reloadNonce ni clic en holder', function () {
    $source = (string) file_get_contents(resource_path('js/Components/Table/ServerTable.tsx'));
    $normalized = (string) preg_replace('/\s+/', ' ', $source);

    expect($source)->toContain("holder.addEventListener('click'")
        ->and($normalized)->toContain("holder.addEventListener('click', (event) => { event.stopPropagation(); });")
        ->and($normalized)->toContain('if (expandedIdRef.current === id) { closeNested(true); return; }')
        ->and($normalized)->toContain('if (accordion && expandedIdRef.current) { const previousId = expandedIdRef.current; destroyNestedTable(); expandedIdRef.current = null; nestedDataRef.current = null; nestedLoadingRef.current = false; findRowById(previousId)?.reformat(); }')
        ->and($normalized)->toContain('if (nestedRowsRef.current) { if (reloadInPlaceRef.current) { reloadInPlaceRef.current = false;')
        ->and($normalized)->toContain('} else { closeNestedRef.current(true); }')
        ->and($normalized)->toContain('if (!stillOnPage) { closeNestedRef.current(true); }')
        ->and($normalized)->not->toContain('closeNestedRef.current(false)')
        ->and($normalized)->toContain('reloadInPlaceRef.current = true; void tableRef.current?.setData();')
        ->and($source)->toContain('stillOnPage')
        ->and($source)->toContain('reloadNestedIfOpen')
        ->and($normalized)->toContain('reloadNestedIfOpen(); }, [nestedRows?.reloadNonce, reloadNestedIfOpen]);')
        ->and($normalized)->toContain('const row = findRowById(id); if (!row) { closeNested(false); return; }')
        ->and($source)->toContain('nestedRows?.reloadNonce')
        ->and($source)->toContain('table.on(\'dataProcessed\'')
        ->and($source)->toContain('expandedIdRef.current === id');
});

it('muestra cargando vacio y cierra la fila si load falla', function () {
    $source = (string) file_get_contents(resource_path('js/Components/Table/ServerTable.tsx'));
    $normalized = (string) preg_replace('/\s+/', ' ', $source);

    expect($source)->toContain("t('cargando')")
        ->and($normalized)->toContain("loading.textContent = t('cargando');")
        ->and($normalized)->toContain('empty.textContent = t(config.emptyLabelKey);')
        ->and($source)->toContain("t('error_carga')")
        ->and($normalized)->toContain("error instanceof Error && error.message ? error.message : t('error_carga');")
        ->and($source)->toContain('toast.error(message)')
        ->and($source)->toContain('closeNested(true)')
        ->and($normalized)->toContain('expandedIdRef.current = null;')
        ->and($normalized)->toContain('if (reformat && previousId) { findRowById(previousId)?.reformat(); }')
        ->and($source)->toContain('t(config.emptyLabelKey)');
});

it('reutiliza claves i18n de filas anidadas en es en y ca', function () {
    $keys = [
        'lotes_desplegar',
        'lotes_sin_lotes',
        'cargando',
        'error_carga',
        'codigo',
        'fecha',
        'saldo',
        'lote_ubicaciones',
        'acciones',
        'ver_detalle',
        'eliminar',
    ];

    foreach (['es', 'en', 'ca'] as $locale) {
        $dict = json_decode((string) file_get_contents(lang_path($locale.'.json')), true, 512, JSON_THROW_ON_ERROR);

        foreach ($keys as $key) {
            expect(array_key_exists($key, $dict))->toBeTrue("Falta la clave {$key} en {$locale}.json");
        }
    }
});

it('pinta el holder anidado con fondo E6F6F2 sin CSS propio en Lotes', function () {
    $css = (string) file_get_contents(resource_path('css/tabulator-erp.css'));
    $index = (string) file_get_contents(resource_path('js/Pages/Inventory/Lots/Index.tsx'));
    $source = (string) file_get_contents(resource_path('js/Components/Table/ServerTable.tsx'));

    $jsWithHex = collect(File::allFiles(resource_path('js')))
        ->filter(fn ($file) => str_contains((string) file_get_contents($file->getPathname()), '#E6F6F2'))
        ->map(fn ($file) => $file->getRelativePathname())
        ->values()
        ->all();

    expect($css)->toContain('.tabulator-nested-holder')
        ->and($css)->toContain('.tabulator.tabulator-erp .tabulator-nested-holder {')
        ->and($css)->toContain('#E6F6F2')
        ->and($css)->toContain(':has(.tabulator-nested-holder)')
        ->and($css)->toContain('height: auto !important')
        ->and($index)->not->toContain('#E6F6F2')
        ->and($index)->not->toContain('<style')
        ->and($source)->not->toContain('#E6F6F2')
        ->and($jsWithHex)->toBeEmpty()
        ->and($css)->toContain('.tabulator.tabulator-erp .tabulator-row .tabulator-cell');
});

it('publica nestedRows en frontend ficha Inventory glosario y module-map', function () {
    $frontend = (string) file_get_contents(base_path('docs/standards/frontend.md'));
    $inventory = (string) file_get_contents(base_path('docs/modules/Inventory.md'));
    $glossary = (string) file_get_contents(base_path('docs/standards/glossary.md'));
    $map = (string) file_get_contents(base_path('docs/standards/module-map.md'));

    expect($frontend)->toContain('nestedRows')
        ->and($frontend)->toContain('8. **Filas anidadas (opt-in `nestedRows`)**')
        ->and($frontend)->toContain('`nestedRows` opt-in (Nested Tables, hija no paginada, R-FE-07)')
        ->and($frontend)->toContain('Nested Tables')
        ->and($frontend)->toContain('R-FE-07')
        ->and($frontend)->toContain('hija no es un segundo ServerTable paginado')
        ->and($inventory)->toContain('c2027-01-01-inventory-lots-nested-rows')
        ->and($inventory)->toContain('nestedRows')
        ->and($inventory)->toContain('19. Subl')
        ->and($inventory)->toContain('Nested Tables')
        ->and($inventory)->toContain('#E6F6F2')
        ->and($glossary)->toContain('`nestedRows`')
        ->and($map)->toContain('c2027-01-01-inventory-lots-nested-rows')
        ->and($map)->toContain('Inventory → Catalog = D');
});
