# Architecture Review Report

Change: c2027-01-01-inventory-lots-nested-rows
Alcance revisado: brief `docs/prompts/c2027-01-01-inventory-lots-nested-rows.md`; `proposal.md`, `design.md` (D1–D7), deltas `specs/inventory-lots/spec.md` y `specs/server-table-reference/spec.md`, `tasks.md`; Gate A `docs/audits/c2027-01-01-inventory-lots-nested-rows-gate-a.md`; matriz `docs/tests/c2027-01-01-inventory-lots-nested-rows.md`; código `resources/js/Components/Table/ServerTable.tsx`, `resources/js/Pages/Inventory/Lots/Index.tsx`, `resources/css/tabulator-erp.css`; backend intacto `LotController`, `LotResource`, `LotPolicy`, `routes/domains/inventory.php`; docs `frontend.md` §3/§4, ficha Inventory, glosario, `module-map.md`; tests `ServerTableNestedRowsTest.php` y `LotCrudTest.php`. Sin migraciones ni rutas nuevas. E2E §4: N/A.

## Spec Compliance
WARN

Comentarios:
- Requisitos ADDED/MODIFIED de `inventory-lots` y `server-table-reference` están implementados: sublíneas dentro del mismo `ServerTable`, acordeón de un producto, disparo solo por chevron, vacío con aviso, fondo `#E6F6F2`, cierre por consulta, recarga tras delete, JSON padre sin colección `lots`, Nested Tables sin Data Tree, hija no paginada, R-FE-07, norma en `frontend.md`.
- Tasks 1.1–4.3, 5.1, 5.2, 5.4 y 5.5 cubiertas con evidencia en código, docs y tests de fuente/Feature. Task 5.3 permanece sin marcar; ver Hallazgos LOW.
- **[MEDIUM]** La opción reutilizable no sanea `headerFilter` en columnas hijas — evidencia: spec `server-table-reference` «Tabla hija no paginada» («SHALL NOT mostrar … filtros de cabecera»); `design.md` D3; `nestedColumnDefinitions` en `resources/js/Components/Table/ServerTable.tsx` (spread de `ColumnDef` sin forzar `headerFilter: false`). El Index de Lotes no declara filtros en hijas, así que este corte cumple el scenario; un consumidor futuro podría heredar filtros y romper el contrato opt-in. No bloquea: el comportamiento exigido en Lotes está cubierto.
- **[LOW]** Task 5.3 sin casilla marcada — evidencia: `openspec/changes/c2027-01-01-inventory-lots-nested-rows/tasks.md` §5.3. La nota de 20 y el registro Gate B documentan `LotCrudTest`, `LotTest` y `ServerTableNestedRowsTest` verdes y fallos baseline ajenos en `ModuleTableReferenceTest`. Trazabilidad de tasks incompleta; no es un hueco de implementación del change.

## Design Compliance
WARN

Comentarios:
- D1: `rowFormatter` + holder en `row.getElement()` + `new Tabulator` hija solo en `ServerTable`; sin `dataTree`; Index de Lotes no importa `tabulator-tables`.
- D2: contrato `NestedRowsConfig` con `load`, `columns`, `rowActions?`, `emptyLabelKey`, `expandLabelKey`, `accordion?` (default `true`), `reloadNonce?`; Acciones se crea con `rowActions` o `nestedRows`; chevron primer botón con `title`/`aria-label`; Lotes pasa `actionsColumnSlots={1}` y no declara `rowActions` de padre; `load` fallido: toast y fila cerrada.
- D4: Index declara `nestedRows`, `load` a `/admin/stocks/lots/products/{id}/lots`, columnas hijas, Ver/`canViewAny`, Eliminar/`can_delete` sin `confirm`, `ConfirmDialog` del Index con código del lote, sin `<section>`/`<table>` HTML, sin `expandedId`/`refreshKey`, doble `reloadNonce` tras delete.
- D5: cierre por mismo chevron, otro padre y `dataProcessed` de consulta; `reloadNonce` de padre marca `reloadInPlaceRef` y no cierra si el producto sigue en página; `nestedRows.reloadNonce` recarga hijas; `stopPropagation` en chevron, holder y acciones hijas; sin `rowClick` de padre.
- D6/D7: i18n reutilizada, `#E6F6F2` solo en `tabulator-erp.css`, docs publicados, sin backend nuevo.
- El mismo hallazgo MEDIUM de filtros de cabecera en columnas hijas incumple el endurecimiento de D3 en el wrapper reutilizable; el consumidor Lotes sí cumple D3/D4.
- **[LOW]** Recálculo de altura distinto del riesgo escrito en D1/D7 — evidencia: `design.md` Risks («`row.reformat()` tras montar la hija»); implementación `scheduleNestedHolderSync` + `row.normalizeHeight()` + CSS `:has(.tabulator-nested-holder)` en `ServerTable.tsx` y `tabulator-erp.css`. El acordeón sigue usando `row.reformat()` al abrir/cerrar/cargar. No rompe D1; es un ajuste de layout no escrito como decisión.

## ERP Alignment
PASS

Comentarios:
- Sin hallazgos. Change de UI: sin migración, Policy, permiso, menú ni ruta nueva. Rutas Lotes siguen `module:stocks` bajo prefix `admin` en `bootstrap/app.php`; hrefs del Index y `load` usan `/admin/stocks/lots*`. `LotController::productLots` mantiene `authorize('viewAny')` (`lots.view`) y `assertEligibleProduct` (tenant/flag → 404). Index usa flags `can` del controller, sin `usePermissions`. V-21 y R-TEN-05 siguen en Feature existentes (`LotCrudTest`: módulo apagado, 403 sin `lots.view`, 404 producto ajeno, Index A no lista B). JSON padre vía `LotResource` sin colección `lots`. Sin `session('currentCompany')`. Super Admin no amplía perímetro: no hay atajo nuevo. Listado padre sigue `<ServerTable>`; hija no es un segundo Index paginado. i18n de claves reutilizadas. R-FE-04: `formatDate` / `formatDecimal(..., 3)` y `valueKind` date/number. R-FE-10: delete no remonta con `key`; recarga in situ. Module ≠ Functionality y tres capas no se tocan.

## Performance Review
PASS

Comentarios:
- Sin hallazgos bloqueantes. Sublíneas se piden al expandir (`GET` por producto); el JSON padre no embebe todos los lotes. Una sola instancia hija; se destruye al cerrar, al reformatear la fila montada y al destruir el padre. No hay N+1 nuevo en listado padre. El `productLots` existente (saldo/ubicaciones por lote) queda fuera de alcance y no se reabre.

## Security Review
PASS

Comentarios:
- Sin hallazgos. No hay rutas ni FormRequests nuevos. Autorización de sublíneas, delete e Index permanece en Policy + Spatie `lots.*` y middleware `module:stocks`. El `load` usa `getJson` same-origin contra el endpoint ya autorizado. UI oculta Ver/Eliminar según `can`/`can_delete`; la barrera sigue en backend. R-TEN-07 no aplica (sin `exists`/`unique` nuevos). Esta revisión no sustituye una auditoría de seguridad profunda.

## Hallazgos

### [CRITICAL]
- Ninguno

### [HIGH]
- Ninguno

### [MEDIUM]
- **[MEDIUM]** Columnas hijas pueden heredar `headerFilter` — evidencia: spec `server-table-reference` requisito «Tabla hija no paginada»; `design.md` D3; `nestedColumnDefinitions` en `resources/js/Components/Table/ServerTable.tsx` — impacto: el contrato reutilizable `nestedRows` no garantiza por sí solo la ausencia de filtros de cabecera; Lotes hoy no los declara.

### [LOW]
- **[LOW]** Task 5.3 sin marcar — evidencia: `tasks.md` §5.3 — impacto: el checklist de apply no refleja el cierre de suites; Gate B ya registró verdes del change y baseline ajeno.
- **[LOW]** Altura del holder vía `normalizeHeight` + CSS `:has`, no vía `reformat` post-montaje — evidencia: `design.md` Risks; `syncNestedHolders` / `scheduleNestedHolderSync` en `ServerTable.tsx`; reglas `:has(.tabulator-nested-holder)` en `tabulator-erp.css` — impacto: desviación menor respecto al riesgo escrito; el mecanismo Nested Tables y el acordeón se mantienen.

## Technical Debt
- **[MEDIUM]** `nestedColumnDefinitions` no fuerza `headerFilter: false` ni elimina `headerFilterKind` al proyectar columnas hijas — evidencia: `ServerTable.tsx` (`nestedColumnDefinitions`, `buildNestedTabulatorOptions`) — impacto: deuda del wrapper opt-in ante el siguiente Index que reutilice `nestedRows`.
- **[LOW]** Aserciones de UI por lectura de fuente (E2E §4 N/A, D7) — evidencia: `tests/Feature/Admin/ServerTableNestedRowsTest.php`, `LotCrudTest` «UI de Lotes…» — impacto: no ejercitan Tabulator en runtime; aceptado por design, no es incumplimiento de este corte.

## Risks
- **[MEDIUM]** Un futuro consumidor de `nestedRows.columns` que copie `headerFilterKind`/`headerFilter` del padre podría mostrar filtros en la hija — evidencia: spec hija sin filtros; spread en `nestedColumnDefinitions` — impacto: regresaría el requisito de tabla hija no paginada/sin filtros fuera de Lotes.
- **[LOW]** Tras delete, `router.delete` redirige al Index (`LotController::destroy` → `stocks.lots.index`) y el Index incrementa ambos `reloadNonce` en `onSuccess` — evidencia: `Lots/Index.tsx`, `LotController.php` — impacto: Inertia `delete` usa `preserveState: true` por defecto; el acordeón depende de que el wrapper no se remonte. Alineado con D4/`reloadNonce`; riesgo residual de runtime, no contradicho por el código revisado.

## Recommendation
APPROVED WITH OBSERVATIONS

Motivo:
No hay CRITICAL ni HIGH. Spec, design D1–D7, tenancy, V-21, R-URL-01, R-FE-07 y el layout Nested Tables de Lotes están implementados. El MEDIUM de saneado de `headerFilter` en columnas hijas es real, no rompe el contrato de este corte (Lotes no declara filtros hijos) y puede seguir el flujo con la observación registrada. Los LOW no bloquean. E2E §4 N/A: no sigue Agent 40. Siguiente paso: Gate C (`/gate-c` en OpenCode). Agent 30 entra con Gate C OK. Esta revisión no archiva.
