# Matriz de tests — `c2027-01-01-inventory-lots-nested-rows`

> Gate A: **OK** (ronda 2, 2027-01-01; informe
> `docs/audits/c2027-01-01-inventory-lots-nested-rows-gate-a.md`). Estado:
> **pre-apply**. Fuentes: brief
> `docs/prompts/c2027-01-01-inventory-lots-nested-rows.md`, `proposal.md`,
> `design.md` (D1–D7), deltas de `specs/` (`inventory-lots`,
> `server-table-reference`) y `tasks.md`.
>
> E2E §4: **N/A** (design D7). La UI se verifica con Pest de fuente/Feature
> (`ServerTableNestedRowsTest` + `LotCrudTest`), más los Feature HTTP ya
> existentes para contrato JSON, tenancy y V-21.

## Cómo ejecutar

PHP 8.3 de Laragon (`C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe`).
No resetear la BD de desarrollo `laravel13_erp` (`migrate:fresh` / wipe
prohibidos); los tests usan SQLite `:memory:` con `RefreshDatabase`.

```powershell
$php = (Get-ChildItem 'C:\laragon\bin\php\php-8.3.36-*\php.exe' | Select-Object -First 1).FullName

# Foco del change
& $php artisan test tests/Feature/Admin/ServerTableNestedRowsTest.php tests/Feature/Inventory/LotCrudTest.php --compact

# Regresión directa de ServerTable, Lotes y estándares
& $php artisan test tests/Feature/Inventory/LotTest.php tests/Feature/Admin/ModuleTableReferenceTest.php tests/Feature/Admin/ServerTableSmokeTest.php tests/Unit/Components/TableFiltersChannelTest.php tests/Architecture/I18nJsonTest.php tests/Architecture/ServerTableEndpointPrefixTest.php --compact

# Calidad (task 5.4)
& $php vendor/bin/pint --dirty
& $php vendor/bin/phpstan analyse --no-progress --memory-limit=1G
npm run typecheck
npm run lint
npm run build
& $php artisan openspec validate c2027-01-01-inventory-lots-nested-rows --strict
# Equivalente CLI si no hay binario openspec en PATH:
npx openspec validate c2027-01-01-inventory-lots-nested-rows --strict
```

Notas de baseline: `npm run typecheck` y `npm run lint` tienen deuda
preexistente en pantallas ajenas; no se aceptan errores nuevos en
`ServerTable.tsx`, `Pages/Inventory/Lots/Index.tsx` ni `tabulator-erp.css`.
No ampliar alcance para arreglar deuda ajena.

## Alcance

Capabilities tocadas:

- `inventory-lots` (MODIFIED + ADDED): sublíneas dentro del mismo
  `ServerTable`, acordeón de un producto, disparo solo por chevron, vacío
  dentro de la fila, fondo `#E6F6F2`, cierre por cambio de consulta y
  recarga tras borrado.
- `server-table-reference` (ADDED): opción opt-in `nestedRows` reutilizable
  con Nested Tables de Tabulator, hija no paginada, R-FE-07 y norma en
  `frontend.md`.

Decisiones D1–D7 relevantes:

- **D1:** Nested Tables (`rowFormatter` + Tabulator hija); fuera Data Tree y
  fuera HTML/`<table>` bajo el paginador.
- **D2:** `nestedRows?: { load, columns, rowActions?, emptyLabelKey,
  expandLabelKey, accordion?, reloadNonce? }`; obligatorios `load`,
  `columns`, `emptyLabelKey`, `expandLabelKey`; `accordion` default `true`;
  Acciones existe con `rowActions` o `nestedRows`; chevron primer botón;
  ancho con slot extra; `stopPropagation`; error de `load` = toast y fila
  cerrada.
- **D3:** hija con datos locales, sin `ajaxURL`, paginación, toolbar, header
  filters, `persistKey`, export, mass actions ni `dataTree`; `langs`/`locale`
  heredados; estilos en `tabulator-erp.css`.
- **D4:** Index de Lotes mantiene ServerTable, endpoint, `persistKey`,
  columnas y flags; `nestedRows` con `load` al endpoint actual; columnas
  hijas y acciones Ver/Eliminar; camino único de borrado con ConfirmDialog
  del Index; sin `<section>`/`<table>` HTML; sin `key={refreshKey}`.
- **D5:** cierre por mismo chevron, otro producto, página/filtro/orden/
  tamaño (y consulta); no cierre por clic en holder, fila padre,
  `reloadNonce` del padre ni `nestedRows.reloadNonce`.
- **D6:** i18n reutilizada es/en/ca; `#E6F6F2` solo en `tabulator-erp.css`;
  docs `frontend.md` §3/§4, ficha Inventory, glosario, module-map.
- **D7:** sin migración, Policy, permiso, menú ni ruta nueva; E2E N/A;
  aserciones de fuente en `ServerTableNestedRowsTest` y adaptación de
  `LotCrudTest`; checks de calidad en task 5.4.

Fuera de alcance (no testear ni implementar): CRUD de lotes, alta, código,
histórico, delete (reglas), puesto, saldo, Data Tree, varios productos
abiertos, clic en fila padre como disparador, segundo ServerTable paginado,
anidar otros Index, `accordion: false`, cambios de JSON/rutas/permisos.

## Archivos objetivo

| Tipo | Ruta |
|---|---|
| Feature nuevo (fuente ServerTable + docs) | `tests/Feature/Admin/ServerTableNestedRowsTest.php` |
| Feature adaptado (Index Lotes, i18n, contrato padre) | `tests/Feature/Inventory/LotCrudTest.php` |
| Regresión ServerTable | `tests/Feature/Admin/ModuleTableReferenceTest.php`, `tests/Feature/Admin/ServerTableSmokeTest.php`, `tests/Unit/Components/TableFiltersChannelTest.php` |
| Regresión Lotes/tenancy/V-21 | `tests/Feature/Inventory/LotTest.php`, `tests/Feature/Inventory/LotMovementTest.php`, `tests/Feature/Inventory/StoresModuleAccessTest.php`, `tests/Architecture/AdminUriPrefixTest.php`, `tests/Architecture/ServerTableEndpointPrefixTest.php` |
| i18n | `tests/Architecture/I18nJsonTest.php` |
| Archivos bajo prueba | `resources/js/components/Table/ServerTable.tsx`, `resources/js/pages/Inventory/Lots/Index.tsx`, `resources/css/tabulator-erp.css`, `docs/standards/frontend.md`, `docs/modules/Inventory.md`, `docs/standards/glossary.md`, `docs/standards/module-map.md` |

## Matriz

Convenciones: P0 = bloqueante (seguridad/tenant/contrato core); P1 = regla
de negocio/UI relevante; P2 = borde/observación. «Fuente» = aserción Pest
sobre el contenido del fichero indicado (D7, E2E §4 N/A). Ningún test de
fuente sustituye a los Feature HTTP de contrato, tenancy y V-21.

### A. Contrato `nestedRows` en ServerTable (D2)

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| A01 | `ServerTableProps` declara `nestedRows?` con los campos D2: `load`, `columns`, `rowActions?`, `emptyLabelKey`, `expandLabelKey`, `accordion?`, `reloadNonce?`; los cuatro primeros no opcionales. Fuente | ServerTableNestedRowsTest | P0 |
| A02 | Sin `nestedRows` no se activa el anidamiento: el chevron y el montaje de hija dependen de `nestedRows`; listado plano conserva columnas, acciones y toolbar actuales. Fuente | ServerTableNestedRowsTest | P0 |
| A03 | `rowActions` de hijas admite `(nested, parent)` y devuelve `Array<RowAction<U> \| false>` con el mismo contrato `RowAction` (icono, `labelKey`, `variant`, `confirm` opcional). Fuente | ServerTableNestedRowsTest | P1 |
| A04 | `emptyLabelKey` y `expandLabelKey` se usan obligatoriamente (sin fallback implícito genérico) en el aviso de vacío y en el chevron. Fuente | ServerTableNestedRowsTest | P1 |
| A05 | `accordion` tiene default `true` (un padre abierto); `false` queda como extensión no consumida y no exige test de comportamiento. Fuente | ServerTableNestedRowsTest | P1 |
| A06 | `reloadNonce` de `nestedRows` es opcional y separado del `reloadNonce` de padre; ambos coexisten en la firma. Fuente | ServerTableNestedRowsTest | P2 |

### B. Nested Tables de Tabulator (D1, D3, R-FE-07)

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| B01 | Nested Tables: `ServerTable.tsx` usa `rowFormatter` sobre la fila padre y crea `new Tabulator` hija dentro del holder de la fila; no usa Data Tree (`dataTree` ausente en ServerTable e Index). Fuente | ServerTableNestedRowsTest | P0 |
| B02 | R-FE-07: solo `ServerTable.tsx` instancia Tabulator; `Pages/Inventory/Lots/Index.tsx` no importa `tabulator-tables` ni contiene `new Tabulator`. Fuente | ServerTableNestedRowsTest + LotCrudTest | P0 |
| B03 | Hija con datos locales: config hija sin `ajaxURL`, paginación, toolbar, header filters, `persistKey`, export, mass actions ni `dataTree`. Fuente | ServerTableNestedRowsTest | P0 |
| B04 | Hija usa `layout: 'fitColumns'` y las `columns` declaradas en `nestedRows.columns`. Fuente | ServerTableNestedRowsTest | P1 |
| B05 | Hija recibe los mismos `langs` (`buildTabulatorLang`) y `locale` que el padre (D3). Fuente | ServerTableNestedRowsTest | P1 |
| B06 | Instancia hija destruida al cerrar, al reformatear la fila y al destruir el padre (sin fugas). Fuente | ServerTableNestedRowsTest | P1 |
| B07 | Tras montar la hija se recalcula la fila padre (`row.reformat()`), cubriendo altura/layout. Fuente | ServerTableNestedRowsTest | P2 |
| B08 | El detalle se inserta en el holder dentro de `row.getElement()` (clase propia de holder anidado), no en un bloque fuera del ServerTable; el Index no renderiza `<section>`/`<table>` de sublíneas. Fuente | ServerTableNestedRowsTest + LotCrudTest | P0 |
| B09 | La hija no es un segundo ServerTable paginado: el Index monta un único `<ServerTable>` y el anidamiento no renderiza otro wrapper ServerTable. Fuente | ServerTableNestedRowsTest | P1 |

### C. Columna Acciones, chevron y acciones hijas (D2, D4, D6)

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| C01 | La columna Acciones se crea si hay `rowActions` **o** `nestedRows`; en Lotes (sin `rowActions` de padre) existe con el chevron como único botón. Fuente | ServerTableNestedRowsTest | P0 |
| C02 | Chevron como primer botón: `ChevronRight` cerrado y `ChevronDown` abierto. Fuente | ServerTableNestedRowsTest | P0 |
| C03 | Chevron accesible con `title` y `aria-label` = `t(expandLabelKey)`; su clic hace `stopPropagation`. Fuente | ServerTableNestedRowsTest | P1 |
| C04 | Ancho de Acciones: `max(actionsColumnSlots, slotsPadre + (nestedRows ? 1 : 0))`; con solo `nestedRows` cubre al menos el slot del chevron sin columna vacía extra (20 concreta `slotsPadre` o pasa `actionsColumnSlots` acorde; Gate A r2 lo dejó como observación). Fuente | ServerTableNestedRowsTest | P1 |
| C05 | Lotes deja de declarar la acción `expand` en `rowActions` de padre; el chevron sale del wrapper. Fuente | LotCrudTest | P1 |
| C06 | Acciones hijas renderizan con `RowAction` (botón/icono/tooltip, `variant: danger`, `stopPropagation`); el `confirm` del wrapper sigue disponible como capacidad genérica, pero Lotes no lo usa. Fuente | ServerTableNestedRowsTest | P1 |
| C07 | Lotes declara hijas Ver (si `canViewAny`) y Eliminar (si `lot.can_delete`), sin `confirm` en Eliminar; Ver navega al histórico `/admin/stocks/lots/{id}/history`. Fuente | LotCrudTest | P0 |

### D. Acordeón, cierre y recarga (D4, D5, specs)

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| D01 | Abrir un segundo producto cierra el primero y abre el segundo (acordeón, default `true`). Fuente | ServerTableNestedRowsTest | P0 |
| D02 | Reabrir el mismo chevron oculta las sublíneas (toggle) y destruye la hija. Fuente | ServerTableNestedRowsTest | P0 |
| D03 | Clic en la fila padre fuera del chevron no despliega ni oculta: no hay handler de expansión en `rowClick` de padre. Fuente | ServerTableNestedRowsTest | P0 |
| D04 | Clic dentro del holder de sublíneas (fuera de Ver/Eliminar) no cierra el padre: `stopPropagation` en holder y acciones. Fuente | ServerTableNestedRowsTest | P0 |
| D05 | Cambiar de página cierra el producto abierto. Fuente | ServerTableNestedRowsTest | P1 |
| D06 | Cambiar un filtro de cabecera cierra el producto abierto. Fuente | ServerTableNestedRowsTest | P1 |
| D07 | Cambiar el orden (sort) cierra el producto abierto. Fuente | ServerTableNestedRowsTest | P1 |
| D08 | Cambiar el tamaño de página cierra el producto abierto. Fuente | ServerTableNestedRowsTest | P1 |
| D09 | Cambio de consulta por filtros avanzados (si el wrapper los tuviera) también cierra; Lotes no declara filtros avanzados. Fuente | ServerTableNestedRowsTest | P2 |
| D10 | `reloadNonce` del padre no cierra el acordeón; si el producto abierto ya no está en la página tras recargar, se cierra. Fuente | ServerTableNestedRowsTest | P1 |
| D11 | `nestedRows.reloadNonce` no cierra: vuelve a llamar `load` y refresca la hija del producto abierto. Fuente | ServerTableNestedRowsTest | P1 |
| D12 | Un cambio de datos por consulta (página/filtro/orden/tamaño) limpia el estado de fila abierta y no deja holder huérfano. Fuente | ServerTableNestedRowsTest | P1 |

### E. Carga, vacío, error y recarga (D2, D4)

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| E01 | Producto con flag y cero lotes se despliega vacío con el aviso `t(emptyLabelKey)` = `lotes_sin_lotes` dentro de la fila/holder. Fuente + Feature tabla/subtítulos existente | ServerTableNestedRowsTest + LotCrudTest | P0 |
| E02 | Mientras `load` está en curso se muestra holder visible con `t('cargando')`. Fuente | ServerTableNestedRowsTest | P1 |
| E03 | Si `load` falla: toast con mensaje del error o `t('error_carga')` y la fila permanece cerrada (no se deja abierta vacía). Fuente | ServerTableNestedRowsTest | P1 |
| E04 | `load` de Lotes llama `GET /admin/stocks/lots/products/{id}/lots` con `getJson` y usa `payload.data`; la apertura ocurre tras resolver. Fuente | LotCrudTest | P0 |
| E05 | `load` vacío no rompe el acordeón: el producto sigue abierto con el aviso y puede cerrarse con el chevron. Fuente | ServerTableNestedRowsTest | P1 |

### F. Index de Lotes (D4)

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| F01 | Conserva `<ServerTable>` grano producto, `endpoint="/admin/stocks/lots/table"`, `persistKey="inventory.lots"`, `exportable={false}`, columnas `product_name`/`product_ref`/`lots_count` y filtros actuales. Fuente | LotCrudTest | P0 |
| F02 | Declara `nestedRows` con `load` al endpoint actual de sublíneas; el JSON padre no trae los lotes. Fuente + Feature `LotCrudTest` | LotCrudTest | P0 |
| F03 | Columnas hijas: `code`, `created_at` con `formatDate`, `balance` con `formatDecimal(…, 3, …)`, `locations` con nombre + saldo 3 decimales y Acciones. Fuente | LotCrudTest | P0 |
| F04 | `emptyLabelKey: 'lotes_sin_lotes'` y `expandLabelKey: 'lotes_desplegar'` en Lotes. Fuente | LotCrudTest | P0 |
| F05 | Caminos de acción: Ver solo con `canViewAny` de props/controller (sin `usePermissions`) y Eliminar solo con `lot.can_delete`; `onClick` de Ver navega al histórico. Fuente | LotCrudTest | P0 |
| F06 | Camino único de borrado: Eliminar hija no declara `confirm`; su `onClick` asigna `pendingDelete` del Index; se mantiene el `ConfirmDialog` del Index con `description` = código del lote; no hay doble diálogo. Fuente | LotCrudTest | P0 |
| F07 | Tras borrar con éxito: incremento de `reloadNonce` del padre y de `nestedRows.reloadNonce`; el producto sigue abierto si permanece en página; sin `key={refreshKey}` que remonte el ServerTable. Fuente + Feature delete existente | LotCrudTest | P1 |
| F08 | Error de borrado sigue mostrando `errors.lot` en la página (sin cambios de regla). Fuente + Feature existente | LotCrudTest | P1 |
| F09 | Eliminado el bloque HTML bajo la tabla: sin `<section>`, sin `<table>` de sublíneas, sin estado `expandedId`/`sublines`, sin `loadSublines` local. Fuente | LotCrudTest | P0 |
| F10 | Conserva `canCreate`, `canViewAny`, `lot.can_delete`, sin `usePermissions` ni `RecordEditLayout`, sin `tabulator-tables`; los flags `can` siguen viniendo del controller (Feature Inertia props). Fuente + Feature | LotCrudTest | P0 |

### G. Backend, contrato JSON, tenancy, V-21 y rutas (D7)

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| G01 | `GET /admin/stocks/lots/products/{product}/lots` mantiene contrato: `data` con `id`, `code`, `created_at`, `balance`, `locations`, `can_delete`, orden `LOWER(code)`, sin `can` top-level. | LotCrudTest (existente) | P0 |
| G02 | Sublíneas 404 para producto ajeno/trashed/sin flag y 403 sin `lots.view` (R-TEN-05). | LotCrudTest (existente) | P0 |
| G03 | V-21: `stocks` apagado bloquea Index, table, sublíneas, histórico, alta y borrado. | LotCrudTest + StoresModuleAccessTest (existentes) | P0 |
| G04 | Sin rutas nuevas: `php artisan route:list --path=stocks/lots` conserva el conjunto actual; `AdminUriPrefixTest` y `ServerTableEndpointPrefixTest` verdes (R-URL-01). | Architecture (existentes) | P0 |
| G05 | El JSON padre `/admin/stocks/lots/table` expone `lots_count` y no incluye una colección `lots` con todos los lotes. | LotCrudTest | P1 |
| G06 | `lots_count` sigue contando solo lotes vivos (trashed excluidos). | LotCrudTest (existente) | P1 |
| G07 | El controller sigue enviando `can` (create/viewAny) al Index y `can_delete` por sublínea; sin cambios de Policy/permisos. | LotCrudTest (existente) | P1 |

### H. i18n (D6)

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| H01 | Claves reutilizadas existen en `es`, `en` y `ca`: `lotes_desplegar`, `lotes_sin_lotes`, `cargando`, `error_carga`, `codigo`, `fecha`, `saldo`, `lote_ubicaciones`, `acciones`, `ver_detalle`, `eliminar`. | LotCrudTest + I18nJsonTest | P0 |
| H02 | Si se añade alguna clave nueva: mismo conjunto en es/en/ca, A–Z, snake_case sin puntos. Preferible no añadir (D6). | I18nJsonTest | P1 |

### I. CSS (D3, D6)

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| I01 | `tabulator-erp.css` define el fondo `#E6F6F2` para la clase del holder anidado (p. ej. `.tabulator-nested-holder`), scoped a la hija. Fuente | ServerTableNestedRowsTest | P0 |
| I02 | `#E6F6F2` aparece solo en `tabulator-erp.css`; `Lots/Index.tsx` no añade CSS/estilos propios de tabla ni `<style>`. Fuente | ServerTableNestedRowsTest | P1 |
| I03 | La regla del holder no repinta globalmente las filas padre: la fila madre conserva el estilo base de `tabulator-erp.css` y sigue distinguible de la hija. Fuente | ServerTableNestedRowsTest | P1 |

### J. Docs y norma (D6, spec `server-table-reference`)

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| J01 | `docs/standards/frontend.md` §3 y §4 documentan `nestedRows` opt-in: Nested Tables, hija no paginada y R-FE-07. | ServerTableNestedRowsTest | P0 |
| J02 | `docs/modules/Inventory.md` recoge alcance de sublíneas anidadas y decisión 19; `docs/standards/glossary.md` incluye `nestedRows`. | ServerTableNestedRowsTest | P1 |
| J03 | `docs/standards/module-map.md` cita el change sin añadir dependencia ni evento nuevo. | ServerTableNestedRowsTest | P2 |

### K. Regresiones de listados planos y contract ServerTable

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| K01 | Un Index plano (Admin Modules) no declara `nestedRows`; el listado plano no gana chevron ni hija. | ServerTableNestedRowsTest + ModuleTableReferenceTest | P0 |
| K02 | Contratos previos de ServerTable intactos: Acciones por slots/iconos, `patchRowAndReformat`, pie Total, range date filter. `ModuleTableReferenceTest` verde. | ModuleTableReferenceTest (existente) | P1 |
| K03 | Canal de filtros de cabecera y serialización intactos. `TableFiltersChannelTest` verde. | TableFiltersChannelTest (existente) | P1 |
| K04 | Smoke de endpoint ServerTable y select-all/mass actions previos sin regresión. `ServerTableSmokeTest` + `CompanyUsersBulkTest` verdes. | Existentes | P1 |
| K05 | `reloadNonce` plano sigue recargando datos in situ sin cerrar/remontar nada; `ServerTableEndpointPrefixTest` y `AdminUriPrefixTest` verdes. | ServerTableNestedRowsTest + Architecture existentes | P1 |
| K06 | Lotes/kardex/tenancy/pertenencia sin regresión: `LotTest`, `LotMovementTest`, `StoresModuleAccessTest` verdes. | Existentes | P1 |

### Comprobaciones de calidad (tasks 5.3–5.4)

| ID | Comprobación | Resultado a registrar en Gate B |
|---|---|---|
| Q01 | `ServerTableNestedRowsTest` + `LotCrudTest` verdes | — |
| Q02 | `LotTest`, `ModuleTableReferenceTest`, `ServerTableSmokeTest`, `TableFiltersChannelTest`, `I18nJsonTest`, `ServerTableEndpointPrefixTest` verdes | — |
| Q03 | `pint --dirty` limpio; `phpstan analyse` 0 errores | — |
| Q04 | `npm run typecheck` y `npm run lint`: sin errores nuevos en `ServerTable.tsx`, `Lots/Index.tsx`, CSS; baseline ajeno documentado si persiste | — |
| Q05 | `npm run build` exit 0; `openspec validate c2027-01-01-inventory-lots-nested-rows --strict` válido | — |

## Tests existentes a adaptar

| Test actual | Cambio necesario | Motivo |
|---|---|---|
| `tests/Feature/Inventory/LotCrudTest.php` › «UI de Lotes y puesto cumple el contrato sin acciones extra» | Conservar aserciones de ServerTable/endpoint/products/canViewAny/can_delete/canCreate/sin usePermissions/sin RecordEditLayout; añadir D4/D7: `nestedRows`, `lotes_sin_lotes`, `lotes_desplegar`, ConfirmDialog Index, sin `<section>`/`<table>` HTML, sin `expandedId`/`refreshKey`, sin `tabulator-tables`, sin acción `expand` de padre. | El contrato UI cambia de bloque HTML a `nestedRows` (D4/D7). |
| `tests/Feature/Inventory/LotCrudTest.php` › «claves i18n usadas por Lotes y puesto existen en los tres idiomas» | Mantener; verificar que las claves de `nestedRows` y del Index (y de ServerTable si se escanea) siguen en es/en/ca. | D6 reutiliza claves; no debe faltar ninguna. |
| `tests/Feature/Inventory/LotCrudTest.php` › tabla padre | Añadir aserción de que el JSON padre no trae colección `lots` (G05). | Spec «El JSON padre SHALL NOT incluir todos los lotes». |
| `tests/Feature/Admin/ServerTableNestedRowsTest.php` | **Nuevo.** Aserciones de fuente de A/B/C/D/E/I/J/K según D7. | E2E §4 N/A; verificación de UI por Pest de fuente. |
| `tests/Feature/Admin/ModuleTableReferenceTest.php` | Sin cambios esperados; re-ejecutar y mantener verde. | Contratos previos de ServerTable (K02). |
| `tests/Unit/Components/TableFiltersChannelTest.php` | Sin cambios esperados; re-ejecutar verde. | Fuente de ServerTable (K03). |
| `tests/Feature/Admin/ServerTableSmokeTest.php`, `tests/Feature/Inventory/LotTest.php`, `LotMovementTest.php`, `StoresModuleAccessTest.php` | Sin cambios esperados; re-ejecutar verdes. | Regresión backend/Lotes/tenancy/V-21 (K04/K06). |
| `tests/Architecture/I18nJsonTest.php`, `AdminUriPrefixTest.php`, `ServerTableEndpointPrefixTest.php` | Sin cambios esperados; re-ejecutar verdes. | i18n y R-URL-01 intactos (G04/H02/K05). |

Nunca borrar/relajar aserciones de seguridad, tenancy o V-21. Los fallos
baseline ajenos ya conocidos (Architecture/EntityCompleteness/CompanyRoles,
typecheck/lint de pantallas ajenas) no se arreglan en este change; se
documentan en Gate B.

## Trazabilidad spec → tests

| Capability / requisito / scenario | Casos |
|---|---|
| `inventory-lots` MODIFIED «Listado por producto con sublíneas» — Scenario: Sublíneas del producto | B08, F02, F03, G01 |
| ídem — Scenario: Sin flag no lista | G01, G06 (tabla existente) |
| ídem — Scenario: Producto con flag y sin lotes (desplegarse vacío con aviso) | E01, E05, F04 |
| ídem — Scenario: `lots_count` ignora trashed | G06 |
| `inventory-lots` ADDED «Acordeón de un producto en Lotes» — Scenario: Abrir un segundo producto | D01 |
| ídem — Scenario: Clic en la fila padre | D03 |
| ídem — Scenario: Reabrir el mismo chevron | D02 |
| ídem — Scenario: Clic dentro de las sublíneas | D04 |
| `inventory-lots` ADDED «Fondo de sublíneas de lote» — Scenario: Color del bloque hijo | I01, I02, I03 |
| `inventory-lots` ADDED «Cierre y recarga de sublíneas» — Scenario: Cambio de página/filtro/orden/tamaño cierra | D05, D06, D07, D08, D09, D12 |
| ídem — Scenario: Borrar lote con producto abierto (sigue abierto y recarga) | F06, F07, D10, D11 |
| ídem — JSON padre no incluye todos los lotes; endpoint actual | F02, G05, G01 |
| `server-table-reference` ADDED «ServerTable con filas anidadas opt-in» — Scenario: Listado sin opción de anidado | A02, K01, K02 |
| ídem — Scenario: Detalle dentro de la fila | B08, F09 |
| `server-table-reference` ADDED «Nested Tables de Tabulator» — Scenario: Sin Tabulator fuera de ServerTable | B01, B02 |
| ídem — Scenario: Data Tree no se usa | B01 |
| `server-table-reference` ADDED «Tabla hija no paginada» — Scenario: Hija sin paginación ni toolbar | B03, B04, B05, B09 |
| `server-table-reference` ADDED «Norma frontend filas anidadas» — Scenario: Norma publicada | J01, J02 |
| D2 contrato `nestedRows` (campos, obligatorios/opcionales, chevron, ancho) | A01–A06, C01–C06 |
| D4 Index de Lotes (columnas hijas, Ver/Eliminar, ConfirmDialog, reloadNonce) | F01–F10, E04 |
| D5 cierre (mismo chevron, otro padre, consulta; no cierre por holder/fila/`reloadNonce`) | D01–D12 |
| D7 sin backend nuevo; R-URL-01 / R-TEN-05 / V-21 | G01–G07, K06 |
| D6 i18n | H01, H02, C03 |
| Docs (ficha Inventory, glosario, module-map) | J02, J03 |
| E2E §4 N/A | Todos los tests UI marcados como «Fuente»; sin `tests/Browser` |

## Riesgos y notas para 20-implementation

- **E2E §4 N/A:** toda la UI se verifica con Pest de fuente/Feature; los
  asserts de fuente deben comprobar el contrato real (no solo nombres de
  props) y los Feature HTTP existentes de Lotes/tenancy/V-21 no se tocan.
- **Fuga de Tabulator hijas:** destruir la hija al cerrar, al `reformat` y al
  destruir el padre; el test de fuente B06 debe cubrir las tres rutas.
- **`reloadNonce` vs cambio de consulta:** D5 exige que `reloadNonce` del
  padre y `nestedRows.reloadNonce` no cierren el acordeón; el cierre solo
  ocurre por página/filtro/orden/tamaño. Si el producto abierto desaparece
  tras la recarga del padre, sí se cierra (D10).
- **Doble ConfirmDialog:** Eliminar hija de Lotes no lleva `confirm`; el
  `ConfirmDialog` del Index se conserva con `description` = código del lote
  (D4/F06). No relajar esta aserción.
- **Ancho de Acciones:** con solo `nestedRows`, verificar que no queda una
  columna vacía extra (C04) y que el chevron es el primer botón.
- **CSS:** `#E6F6F2` solo en `tabulator-erp.css` y scoped al holder anidado
  (I01–I03); sin `<style>` ni CSS de tabla en `Lots/Index.tsx`.
- **i18n:** reutilizar claves existentes; si se añade alguna, es/en/ca en
  orden A–Z y `I18nJsonTest` verde (H01–H02).
- **Deuda ajena:** fallos baseline de typecheck/lint/Architecture fuera de
  los ficheros del change se documentan en Gate B, no se arreglan aquí.

## Registro Gate B (rellenar tras 20)

- **Fecha:** 2027-01-01
- **Revisor:** Test Architecture (Gate B, OpenCode)
- **Rama:** `c2027-01-01-inventory-lots-nested-rows`
- **Dictamen:** **OK** — sin correcciones bloqueantes; siguiente rol:
  `25-architecture-review` en Cursor.

### Suite ejecutada

PHP 8.3 Laragon (`C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe`).
Tests sobre SQLite `:memory:` + `RefreshDatabase`; sin reset de BD local.

| Comando | Resultado |
|---|---|
| `php artisan test tests/Feature/Admin/ServerTableNestedRowsTest.php tests/Feature/Inventory/LotCrudTest.php --compact` | **43 passed**, 573 assertions |
| `php artisan test tests/Feature/Inventory/LotTest.php tests/Feature/Inventory/LotMovementTest.php tests/Feature/Inventory/StoresModuleAccessTest.php tests/Unit/Components/TableFiltersChannelTest.php tests/Architecture/I18nJsonTest.php tests/Architecture/ServerTableEndpointPrefixTest.php tests/Architecture/AdminUriPrefixTest.php --compact` | **82 passed**, 431 assertions |
| `php artisan test ... ModuleTableReferenceTest.php ServerTableSmokeTest.php CompanyUsersBulkTest.php --compact` | 6 fallos **baseline ajenos** (ver abajo): 5 failed + 1 error, 107 passed |
| `php vendor/bin/pint --dirty` | limpio (Pint ajustó comillas en `ServerTableNestedRowsTest.php`) |
| `php vendor/bin/phpstan analyse --no-progress --memory-limit=1G` | 0 errores |
| `npm run typecheck` | falla solo por deuda baseline en páginas ajenas (`CommercialLinkWorksitesPanel`, `DelegationLinkedWorkplacesTable`, `Gallery/Index`, `Worksites/Index`, `Stores/Index`); 0 errores en `ServerTable.tsx` y `Lots/Index.tsx` |
| `npm run lint` | 29 problemas baseline; 0 en `Lots/Index.tsx`; en `ServerTable.tsx` persisten los 2 `react-hooks/refs` ya presentes en HEAD (Q04) |
| `npm run build` | exit 0 (`✓ built`) |
| `npx openspec validate c2027-01-01-inventory-lots-nested-rows --strict` | **Change ... is valid** |
| `php artisan route:list --path=stocks/lots` | 8 rutas, mismas que antes; sin rutas nuevas (R-URL-01) |

**Fallos baseline ajenos documentados (no imputables al change; `git diff`
solo toca frontend, docs y tests):**
- `ModuleTableReferenceTest`: `Module` slug `configuracion` ausente en
  `AdminCatalogSeeder` (error) y 422 vs redirect en status inválido (failed).
- `ServerTableSmokeTest` › «Index Module responde JSON de ServerTable»: misma
  ausencia del slug `configuracion`.
- `CompanyUsersBulkTest`: 3 fallos 403/errores de permisos/seeders ajenos a
  Lotes/ServerTable.

### Gap-analysis contra la matriz

Implementación real contrastada con D1–D7, specs y matriz: sin fallos de
negocio. P0/P1 de contrato HTTP/JSON, tenancy (404 ajeno/trashed/sin flag,
403 sin `lots.view`), V-21, R-URL-01, `lots_count` sin trashed y ausencia de
`lots` en el JSON padre ya estaban cubiertos por los Feature existentes
(verdes). Los huecos detectados eran de **cobertura de fuente** en
`ServerTableNestedRowsTest` y `LotCrudTest` (aserciones demasiado laxas o
ausentes), ya cerrados:

- **A/B:** guarda del chevron solo con `nestedRowsEnabled`; dos `reloadNonce?`
  separados; `rowFormatter` condicional; `el.appendChild(holder)`;
  `nestedColumnDefinitions(config.columns)`; pase `queueMicrotask` +
  `row.reformat()`; tres rutas de destrucción (cerrar/`reformat`/destroy
  padre); ausencia en la hija de `ajaxURL`, paginación, toolbar, header
  filters, `persistKey`, export, mass actions y `dataTree`.
- **C:** ternario `ChevronDown`/`ChevronRight`, `aria-expanded`,
  `toggleNestedRef` con `stopPropagation`; test nuevo de `renderNestedActions`
  (`rowActions(nested, parent)`, danger, `confirm` opcional, `stopPropagation`);
  Lotes sin prop `rowActions` de padre, sin acción `expand`, `variant: danger`
  y `actionsColumnSlots={1}`.
- **D/E:** aserciones estructurales de acordeón (abrir otro cierra el
  anterior), toggle del mismo chevron, `stopPropagation` del holder, cierre por
  `dataProcessed` en cambio de consulta, no cierre por `reloadNonce` del padre
  (solo cierre si el producto ya no está en página), recarga por
  `nestedRows.reloadNonce`; `loading.textContent = t('cargando')`,
  `empty.textContent = t(config.emptyLabelKey)` y rama de error
  (`error.message ?? t('error_carga')`, toast + `closeNested(true)`), sin que
  las aserciones casen con `buildTabulatorLang`.
- **F:** `endpoint`, `persistKey="inventory.lots"`, `exportable={false}`,
  columnas padre y `headerFilterKind`; `nestedRows={nestedRows}` y
  `load` con `products/${row.id}/lots` devolviendo `payload.data`; formato
  3 decimales y `store_name`; `router.visit` al histórico; ConfirmDialog con
  `description={pendingDelete?.code}`; incremento de ambos `reloadNonce` en
  `onSuccess`; `errors?.lot`/`errors.lot`; ausencia de `expandedId`,
  `sublines`, `loadSublines`, `refreshKey`, `tabulator-tables`, `confirm:`;
  bloque `nestedRows` de Lotes sin `headerFilter`/`ajaxURL`/`persistKey`.
- **H/I/J:** claves H01 verificadas en `es`/`en`/`ca` (test explícito y
  `ServerTable.tsx` añadido al escáner de claves de `LotCrudTest`); `#E6F6F2`
  ausente en todo `resources/js` (escaneo recursivo) y selector scoped en
  `tabulator-erp.css`; `frontend.md` §3 y §4, ficha Inventory con decisión 19,
  glosario y module-map asertados.

### Tests añadidos / ajustados

- `tests/Feature/Admin/ServerTableNestedRowsTest.php`: endurecido el contrato
  (A/B/C/D/E/I/J/H) y añadidos 2 tests:
  - acciones hijas `RowAction` con `danger`/`confirm` opcional/`stopPropagation`;
  - claves i18n H01 presentes en `es`, `en`, `ca`.
- `tests/Feature/Inventory/LotCrudTest.php`: endurecidas las aserciones de
  Index (F01–F10/C05/C07), bloque `nestedRows` sin filtros/`ajaxURL`/`persistKey`
  y `ServerTable.tsx` incluido en el escáner i18n. Sin relajar aserciones
  previas de tenancy, permisos ni contrato JSON.

### Riesgos / observaciones abiertos (no bloquean Gate B)

- `nestedColumnDefinitions` hace `{...col, headerSort: false}` pero no fuerza
  `headerFilter: false`; hoy las columnas hijas de Lotes no declaran filtros
  (verificado), así que el contrato D3 se cumple en este change. Si un futuro
  consumidor pasa `headerFilter` en `nestedRows.columns`, podría heredarlo: 25
  puede dejarlo como recomendación de endurecimiento.
- El pase de altura (`queueMicrotask` → `row.reformat()`) reconstruye la hija
  una vez tras el primer montaje (sin fuga; coste bajo y estado correcto).
- Deuda baseline de `typecheck`/`lint`/tests backend ajenos permanece intacta y
  fuera de alcance; no se arregla en este change.

### Devoluciones

Ninguna a 20/25/10. Implementación y specs alineadas; solo faltaba
endurecimiento de tests, ya aplicado.
