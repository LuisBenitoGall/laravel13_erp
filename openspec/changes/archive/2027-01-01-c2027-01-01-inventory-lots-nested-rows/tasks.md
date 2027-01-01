# Tasks

## 1. Docs (playbook §1 / §8)

- [x] 1.1 Ficha Inventory: alcance de sublíneas
      anidadas, checklist V-01..V-21 de este
      corte y decisión 19. Verificar texto
      alineado a specs y design D1–D7
- [x] 1.2 Glosario `nestedRows`; `module-map.md`
      cita el change sin dependencia nueva.
      Verificar naming `nestedRows` y que
      Inventory → Catalog/Admin no cambia
- [x] 1.3 `frontend.md` §3 y catálogo §4:
      opción opt-in `nestedRows` (Nested
      Tables, hija no paginada, R-FE-07).
      Verificar el texto publicado

## 2. Datos y backend (playbook §3 / §4)

- [x] 2.1 Sin migración, Policy, permiso, menú
      ni ruta nueva. Verificar
      `php artisan route:list --path=stocks/lots`
      igual que hoy y URIs `/admin/stocks/lots*`
- [x] 2.2 Contrato JSON de
      `GET /admin/stocks/lots/products/{product}/lots`
      intacto. Verificar Feature sublíneas
      existentes (orden, 404 tenant/flag,
      `can_delete`) siguen verdes
- [x] 2.3 V-21 y R-TEN-05: rutas Lotes siguen
      `module:stocks`; company A no lee
      sublíneas de B. Verificar Feature
      aislamiento y `AdminUriPrefixTest`

## 3. ServerTable `nestedRows` (playbook §5)

- [x] 3.1 Prop opt-in `nestedRows` según D2:
      `load`, `columns`, `rowActions?`,
      `emptyLabelKey` y `expandLabelKey`
      obligatorios; `accordion?` default
      true (false no consumido);
      `reloadNonce?`. Sin la prop, listado
      plano. Verificar aserciones D7 en
      `ServerTableNestedRowsTest` (campos
      D2 + Modules Index sin `nestedRows`)
- [x] 3.2 Nested Tables: `rowFormatter` +
      Tabulator hija solo en `ServerTable`;
      destruir hija al cerrar/`reformat`/
      destroy. Sin `dataTree`. Verificar
      aserciones D7: `rowFormatter`,
      `new Tabulator`, no `dataTree`,
      Lotes no importa `tabulator-tables`
- [x] 3.3 Hija local: sin `ajaxURL`,
      paginación, toolbar, header filters,
      persistencia, export ni mass actions;
      `langs`/`locale` del padre. Columna
      Acciones aunque no haya `rowActions`
      de padre; chevron con
      `expandLabelKey`, `title` y
      `aria-label`; ancho con slot extra
      del chevron. `load` fallido: toast y
      fila cerrada. Verificar aserciones
      D7 de hija, i18n, Acciones y chevron
- [x] 3.4 Cierre D5: mismo chevron, otro
      padre, página/filtro/orden/tamaño.
      Clic en fila padre o holder no
      cierra. `reloadNonce` (padre y
      anidado) no cierra. Verificar
      aserciones D7 de `stopPropagation`,
      listeners de cierre y `reloadNonce`
- [x] 3.5 CSS `tabulator-erp.css`: holder
      anidado fondo `#E6F6F2`; fila madre
      distinguible. Verificar aserción D7
      del hex y que Lotes no añade CSS
      de tabla propio

## 4. Index de Lotes (playbook §5)

- [x] 4.1 Index declara `nestedRows` (D4):
      `load` al endpoint actual; columnas
      código, fecha, saldo, ubicaciones,
      Acciones; `emptyLabelKey`
      `lotes_sin_lotes`; `expandLabelKey`
      `lotes_desplegar`; Ver/`can.viewAny`;
      Eliminar/`can_delete` **sin**
      `confirm`; `onClick` fija
      `pendingDelete`; ConfirmDialog del
      Index. Verificar aserciones D7 del
      Index (incluye ausencia de
      `<section>`/`<table>` HTML,
      `expandedId` y `usePermissions`)
- [x] 4.2 Tras delete: `reloadNonce` padre +
      `nestedRows.reloadNonce`; producto
      sigue abierto si permanece en
      página. Sin `key={refreshKey}`.
      Verificar aserciones D7 de
      `reloadNonce`/ausencia de `key` y
      Feature delete existente
- [x] 4.3 i18n: reutilizar claves actuales;
      si hace falta clave nueva, es/en/ca
      A–Z. Verificar `I18nJsonTest` y
      claves usadas por Lotes

## 5. Tests y cierre (playbook §7)

- [x] 5.1 Adaptar `LotCrudTest` «UI de Lotes
      y puesto cumple el contrato»:
      conservar `ServerTable`,
      `/admin/stocks/lots/table`,
      `/admin/stocks/lots/products/`,
      `canViewAny`, `lot.can_delete`,
      `canCreate`, sin `usePermissions`
      ni `RecordEditLayout`; añadir
      `nestedRows`, `lotes_sin_lotes`,
      `lotes_desplegar`, ConfirmDialog
      del Index, sin `<section>`/`<table>`
      HTML de sublíneas, sin
      `expandedId`, sin `key={refreshKey}`,
      sin `tabulator-tables`. Verificar
      ese test
- [x] 5.2 Crear
      `tests/Feature/Admin/ServerTableNestedRowsTest.php`
      con las aserciones D7 de
      `ServerTable.tsx` (contrato D2,
      Nested Tables, no `dataTree`, hija
      no paginada, `langs`/`locale`,
      Acciones solo con `nestedRows`,
      chevron accesible, acordeón/cierre,
      `reloadNonce` no cierra,
      `emptyLabelKey`, `#E6F6F2`,
      Modules sin `nestedRows`, R-FE-07).
      Verificar el test
- [x] 5.3 Suites Inventory Lotes
      (`LotCrudTest`, `LotTest`) y
      `ServerTableNestedRowsTest` +
      `ModuleTableReferenceTest` verdes.
      Verificar `php artisan test --compact`
      de esos ficheros
      Nota 20: `LotCrudTest`, `LotTest` y
      `ServerTableNestedRowsTest` verdes.
      `ModuleTableReferenceTest` falla en
      tests ajenos al change (slug
      `configuracion` ausente en seeder;
      422 vs redirect en status inválido).
      No se corrige aquí (matriz: deuda
      baseline).
      Nota 30: re-ejecutado tras el fix de
      cierre D5 (`closeNested(true)`).
      NestedRows+LotCrud 43 passed / 579
      assertions. LotTest verde. Baseline
      ajeno de ModuleTableReferenceTest /
      ServerTableSmokeTest se mantiene
      documentado.
- [x] 5.4 Pint + PHPStan +
      `npm run typecheck` + `npm run lint`
      + `npm run build` +
      `openspec validate
      c2027-01-01-inventory-lots-nested-rows
      --strict`. Verificar dirty /
      analyse / typecheck / lint / build
      / validate strict
      Nota 20: Pint y PHPStan limpios;
      `npm run build` y validate --strict
      OK. typecheck/lint: sin errores
      nuevos en `ServerTable.tsx`,
      `Lots/Index.tsx` ni CSS; persiste
      deuda baseline ajena (matriz Q04).
      `ServerTable.tsx` conserva los 2
      avisos `react-hooks/refs` ya
      presentes en HEAD.
- [x] 5.5 E2E §4: N/A (design). Verificar
      no hay tasks 40

## Workflow follow-up

- Correcciones Gate A aplicadas por 10.
  Pendiente repetir Gate A (`/gate-a`).
- 20 no empieza sin Gate A OK y matriz
  `docs/tests/c2027-01-01-inventory-lots-nested-rows.md`.
- Archive tras 25 (40 N/A).
