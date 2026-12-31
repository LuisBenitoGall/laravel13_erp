# Matriz de tests — c2026-12-30-inventory-lots-crud

> Gate A: **OK** (2026-12-30). Gate B (`test-hardening`): **OK para el alcance
> de Lotes** (2026-12-30), con deuda baseline ajena documentada en el registro.
> Pendiente: informe de 25 y Gate C antes de `/opsx-archive`.
>
> Fuentes: `docs/prompts/c2026-12-30-inventory-lots-crud.md`, `proposal.md`,
> `design.md` (D1–D9), deltas de `specs/` y `tasks.md`.
>
> E2E §4: **N/A** (CRUD; no flujo crítico de navegador).

## Cómo ejecutar

Especificaciones locales (SQLite `:memory:` salvo indicación):

```powershell
$php = 'C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe'
& $php artisan test tests/Feature/Inventory/LotCrudTest.php
& $php artisan test tests/Feature/Inventory/LotMovementTest.php
& $php artisan test tests/Feature/Inventory tests/Architecture tests/Feature/Catalog/ProductStockFlagsTest.php
```

Paridad MySQL: CI usa MySQL 8.4 strict (`utf8mb4_unicode_ci`). Los casos de
unicidad CI y orden `LOWER(code)` deben pasar también en CI; no resetear la BD
de desarrollo `laravel13_erp`.

## Alcance

Cubre `inventory-lots` (nueva), `inventory-stock-lots`, `inventory-stock-entry`,
`inventory-stock-movements`, `inventory-stock-history`, `stocks-module` y
`catalogue-product-stock-flags`.

Fuera de alcance (no testear ni implementar): patrones de lote, renombrar código,
caducidad/FEFO, OT, series, columna lote en histórico de producto, atajo de
sublínea al puesto, Edit/Update de lote.

## Archivos objetivo

| Tipo | Ruta |
|---|---|
| Feature CRUD/Index/History | `tests/Feature/Inventory/LotCrudTest.php` (propuesto) |
| Feature puesto/selector/Actions | `tests/Feature/Inventory/LotMovementTest.php` (propuesto) |
| Feature kardex/lotes existente | `tests/Feature/Inventory/LotTest.php` (adaptar) |
| Helpers | `tests/Feature/Inventory/InventoryTesting.php` (ampliar) |
| Menú/módulo/permisos | `tests/Feature/Inventory/StoresModuleAccessTest.php`, `InventoryTest.php`, `StoreMapContractTest.php` (adaptar) |
| Arquitectura entidad | `tests/Architecture/EntityCompletenessTest.php` (quitar excepción Lot) |

## A. Datos, Functionality, menú y seed (D1, D2, stocks-module)

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| A01 | `AdminCatalogSeeder` registra `stocks` Optional Active con Functionalities `['stores','inventory','lots']` por `sort`; `lots` Active | StoresModuleAccessTest | P0 |
| A02 | Se provisionan `lots.view`, `lots.viewAny`, `lots.create`, `lots.update`, `lots.delete` y `stocks.access` | StoresModuleAccessTest | P0 |
| A03 | Manager de company autorizada y módulo Active recibe los 5 permisos `lots.*` vía `SyncManagerPermissionsForCompany`; sin autorización no | StoresModuleAccessTest | P0 |
| A04 | Plantilla guest local y de plataforma siguen con **0 permisos** (regresión; no se seedea guest) | Admin/CompanyRolesTest + PlatformRolesTest | P0 |
| A05 | `RealignMenuCatalog` deja `lots` tras `inventory` y es idempotente; `ensureStocksFunctionalities` crea `lots` | StoresModuleAccessTest o LotCrudTest | P1 |
| A06 | Menú Stocks muestra `stores`, `inventory`, `lots` con href `/admin/stocks/lots`; visible solo con `lots.view` + capas SaaS + `stocks.access` | StoresModuleAccessTest | P0 |
| A07 | Usuario solo con `lots.view` ve el ítem Lotes y no Almacenes/Inventario; sin `lots.view` no lo ve; Super Admin sí | StoresModuleAccessTest | P1 |
| A08 | Módulo no disponible (inactive/unauthorized/company off) oculta Lotes del menú | StoresModuleAccessTest | P1 |
| A09 | `ensureStocksCatalog()` crea `lots`; `lotsPermissions()` devuelve `stocks.access` + 5; `actingLotsUser()` por defecto 5 permisos | InventoryTesting (usado por Feature) | P0 |

## B. Rutas, Policy, permisos, tenant y V-21 (D1, D2, D9)

Rutas esperadas: `stocks.lots.{index,create,store,table,products.lots,history,history.table,destroy}`
bajo `/admin/stocks/lots*`; `stocks.inventory.products.lots` bajo
`/admin/stocks/inventory/products/{product}/lots`. Sin edit/update/PUT/PATCH.

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| B01 | Existen y resuelven las 8 rutas de Lotes + endpoint puesto; nombres y URIs del design; `Route::has('stocks.lots.edit')` y `.update` false; no verbos PUT/PATCH | LotCrudTest | P0 |
| B02 | `AdminUriPrefixTest` y `ServerTableEndpointPrefixTest` verdes | Arch | P0 |
| B03 | `module:stocks`: módulo off/inactive/unauthorized/company off → 403/denegación en **cada** ruta de Lotes y en endpoint puesto (V-21) | LotCrudTest / LotMovementTest | P0 |
| B04 | Sin login: rutas web redirigen a login (o 401 JSON según patrón); no 200 | LotCrudTest | P1 |
| B05 | Index y `table`: sin `lots.view` → 403; con `lots.view` → 200 | LotCrudTest | P0 |
| B06 | Sublíneas `products.lots`: sin `lots.view` → 403; con `lots.view` → 200 | LotCrudTest | P0 |
| B07 | Create/store: sin `lots.create` → 403; con `lots.create` → 200/redirect | LotCrudTest | P0 |
| B08 | Destroy: sin `lots.delete` → 403 y lote vivo; con `lots.delete` (aunque sin `lots.view`) y vacío → elimina | LotCrudTest | P0 |
| B09 | History/history.table: sin `lots.viewAny` → 403; con `lots.viewAny` (aunque sin `lots.view`) → 200 | LotCrudTest | P0 |
| B10 | Actor solo `lots.view`: Index/sublíneas 200; create/store/delete/history 403 | LotCrudTest | P1 |
| B11 | Actor solo `lots.viewAny`: Index/sublíneas 403; history 200 | LotCrudTest | P1 |
| B12 | Tenant R-TEN-05: Index/table de A nunca listan productos de B; `lots_count` de A solo cuenta lotes de A | LotCrudTest | P0 |
| B13 | Sublíneas de producto de B como A → 404 (no 200 vacío ni 403 si el recurso es ajeno) | LotCrudTest | P0 |
| B14 | History/history.table de lote de B como A → 404 | LotCrudTest | P0 |
| B15 | Destroy de lote de B como A (con `lots.delete`) → 404 y el lote de B sigue vivo | LotCrudTest | P0 |
| B16 | Store con `product_id` de B → error validación en `product_id`, sin lote | LotCrudTest | P0 |
| B17 | Create no colisiona entre companies/otros productos: mismo código en B o en otro producto de A se acepta | LotCrudTest | P0 |
| B18 | Lote trashed: history/history.table → 404; destroy → 404; no aparece en sublíneas ni `lots_count` | LotCrudTest | P0 |
| B19 | Densidad de permisos en endpoint puesto: `inventory.create` + `module:stocks`; `lots.view` ausente no bloquea; sin `inventory.create` → 403 | LotMovementTest | P0 |
| B20 | Actor con `inventory.create` y sin `lots.create`: elegir `lot_id` permitido; enviar `new_lot_code` → 403 (no 422) | LotMovementTest | P0 |

## C. Index, tabla y sublíneas (D3)

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| C01 | Index Inertia componente `Inventory/Lots/Index`; props `can` (`create`, `delete`, `viewAny`) calculadas en controller según permisos (no `usePermissions` en cliente) | LotCrudTest | P0 |
| C02 | `table`: lista solo productos de company, `stock_management=true`, `batch_management=true`, no trashed; excluye sin flag, sin stock, trashed | LotCrudTest | P0 |
| C03 | Producto con flag y 0 lotes aparece con `lots_count=0`; producto sin flag no aparece | LotCrudTest | P1 |
| C04 | Columnas/JSON padre: `product_name`, `product_ref` (fallback `manual_ref`), `lots_count` (solo vivos; borrado decrementa) | LotCrudTest | P0 |
| C05 | Filtros `product_name` y `product_ref`; orden por defecto `product_name` asc; sort `product_ref` y `lots_count` disponibles | LotCrudTest | P1 |
| C06 | Sublíneas JSON exacto: `{data:[{id,code,created_at,balance,locations,can_delete}]}`; sin `can.viewAny`; `created_at` ISO; `balance` escala 3 | LotCrudTest | P0 |
| C07 | Sublíneas orden `LOWER(code)` asc + `id` (probar `A`, `b`, `01`, `-A` si aplica: orden determinista, sin especializar `1`) | LotCrudTest | P1 |
| C08 | `balance` = suma de saldos por almacén (p. ej. 7+4=11; negativo -2); lote sin líneas `balance=0.000`, `locations=[]` | LotCrudTest | P0 |
| C09 | `locations`: solo almacenes no soft-deleted con saldo de lote ≠ 0; incluye almacén Inactive; excluye trashed; orden `store_name` asc, `store_id` asc; sin celdas | LotCrudTest | P0 |
| C10 | `can_delete`: true solo si vacío en todos los almacenes **y** actor tiene `lots.delete`; false con saldo/negativo/+5−5; false sin permiso | LotCrudTest | P0 |
| C11 | Sublíneas 404: producto ajeno, trashed, sin `stock_management`, sin `batch_management` | LotCrudTest | P0 |
| C12 | UI Index: ServerTable padre + sublíneas desplegables; Ver visible solo con `can.viewAny`, Eliminar solo con `can_delete`; sin acción Edit; sin columnas extra de lote en histórico de producto | LotCrudTest (asserts Inertia/UI/source según patrón) | P1 |

## D. Alta manual de lote (D5, D6)

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| D01 | Create Inertia props `products`: solo company, `stock_management=true`, `batch_management=true`, no trashed; forma `{id,name,ref}` | LotCrudTest | P0 |
| D02 | POST alta válida: crea lote con `company_id`, `product_id`, `code`; sin líneas `Stock`, saldo 0; redirect `stocks.lots.index` + flash success; `lots_count` incrementa | LotCrudTest | P0 |
| D03 | `product_id`: required, exists same company, flags true, no trashed → errores `product_id` (casos B16, sin flag, trashed, faltante) | LotCrudTest | P0 |
| D04 | `code` regex `^[A-Za-z0-9_-]{1,50}$` tras trim: acepta 1 y 50; rechaza 51, vacío/espacios, acentos, `.`, `/`, espacio interno; errores en `code` | LotCrudTest | P0 |
| D05 | Trim: `"  L-9  "` se guarda `L-9`; case informado se preserva (`Ab-1` queda `Ab-1`) | LotCrudTest | P0 |
| D06 | `1` rechazado (reservado, mensaje clave `kardex_lote_codigo_reservado`); `01` aceptado; `-1`/`_1`/`10` válidos | LotCrudTest | P0 |
| D07 | Duplicado vivo exacto `L-1` → error en `code`, sin segundo lote | LotCrudTest | P0 |
| D08 | Duplicado vivo solo case `L-1` vs `l-1` → error en `code` (SQLite y MySQL CI) | LotCrudTest | P0 |
| D09 | Restore de soft-deleted: recrear `L-2` mismo producto restaura mismo `id`, `created_at` e histórico (sin nueva fila); código original se conserva si se informa variante de case | LotCrudTest | P0 |
| D10 | Restore no cruza: soft-deleted de otro producto/company no se restaura ni bloquea | LotCrudTest | P0 |
| D11 | `QueryException` de unique → `ValidationException` en `code` (no 500); cubrir Action directamente si la carrera no es determinista | LotCrudTest | P1 |
| D12 | CreateLot directo valida producto company/flags/no trashed, regex, `1`, CI; callables existentes de bootstrap no rompen | LotTest (adaptar) | P1 |

## E. Borrado (D8)

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| E01 | Borrar lote vacío (sin líneas): redirect Index + flash success; soft delete (`deleted_at` no null, fila con `withTrashed`); desaparece de sublíneas/`lots_count`; sin force delete | LotCrudTest | P0 |
| E02 | Borrar lote con histórico pero saldo 0 en todos los almacenes: permitido; filas `Stock` se conservan | LotCrudTest | P0 |
| E03 | Rechazo con saldo ≠ 0 en un almacén (+5): `ValidationException` en `lot` / redirect con `assertSessionHasErrors('lot')`; lote sigue vivo | LotCrudTest | P0 |
| E04 | Rechazo con negativo (−2) en un almacén | LotCrudTest | P0 |
| E05 | Rechazo neto company 0: +5 en A y −5 en B → error `lot`, lote vivo | LotCrudTest | P0 |
| E06 | Segundo DELETE / lote trashed → 404; history de trashed → 404 | LotCrudTest | P0 |
| E07 | Lote `1` vacío con flag on se puede borrar; después entrada flag off restaura mismo id (enlaza con D11/G10) | LotCrudTest + LotMovementTest | P0 |
| E08 | DeleteLot directo: `ValidationException` en `lot` si no vacío; soft delete si vacío; lock/transacción verificados por revisión de código | LotCrudTest | P1 |
| E09 | Delete con `lots.delete` sin `lots.view` funciona; sin `lots.delete` 403; tenant B → 404 (B15) | LotCrudTest | P0 |

## F. Histórico de lote (D9)

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| F01 | GET history Inertia reutiliza página History; props `lot` `{id,code}`, `product` `{id,name}`, `can` | LotCrudTest | P0 |
| F02 | `history.table` devuelve solo líneas del lote (dos almacenes), con columnas del histórico (`created_at`, `store_name`, `movement_name`, `quantity` con signo, `result`, `bin_code`), sin columna lote propia; orden default `created_at`/`id` desc | LotCrudTest | P0 |
| F03 | Filtros del histórico funcionan acotados al lote: fecha rango, almacén, tipo movimiento, celda, cantidad, resultado, search; sortables básicos | LotCrudTest | P1 |
| F04 | 404 lote ajeno/trashed; 403 sin `lots.viewAny`; V-21 módulo off | LotCrudTest | P0 |
| F05 | Histórico de producto intacto: sin columna lote, mismos datos que antes (tests existentes verdes) | LotTest / StockHistoryTest | P0 |

## G. Puesto, selector y kardex (D2, D5, D7)

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| G01 | Movements props incluyen `product.batch_management`, contexto `lot_id`, `can.create_lot`; query `lot` precarga `context.lot_id`; flag off indica ausencia de selector | LotMovementTest | P0 |
| G02 | GET `stocks.inventory.products.lots`: `{data:[{id,code}]}`; solo lotes vivos del producto, orden `LOWER(code)` + `id`; auth `inventory.create`; sin `lots.view` permitido | LotMovementTest | P0 |
| G03 | Endpoint puesto 404: producto ajeno, trashed, sin `stock_management`, sin `batch_management`; 403 sin `inventory.create`/módulo off | LotMovementTest | P0 |
| G04 | Flag off: `lot_id` y `new_lot_code` prohibidos (errores en campo), `lot_code` prohibido; comportamiento actual de entrada/devolución/FIFO intacto | LotMovementTest + LotTest (adaptar) | P0 |
| G05 | Flag on, Sum y InternalReturn (EM/DI): exactamente uno de `lot_id`/`new_lot_code`; ambos → error en `lot_id`; ninguno → error en `lot_id` | LotMovementTest | P0 |
| G06 | Flag on, Subtract/Transfer: `lot_id` opcional; `new_lot_code` prohibido (error `new_lot_code`); `lot_code` prohibido | LotMovementTest | P0 |
| G07 | Validación `lot_id`: exists, misma company, no trashed, mismo `product_id` → errores `lot_id` en ajeno/trashed/otro producto/inexistente | LotMovementTest | P0 |
| G08 | `new_lot_code`: reglas D5 (trim, regex, 50, `1`, case); duplicado vivo → error `new_lot_code`; `QueryException` unique → error `new_lot_code`; sin `lots.create` → 403 | LotMovementTest | P0 |
| G09 | Entrada Sum flag on con `lot_id`: suma solo a ese lote/almacén; `StockTotal` y saldo cuadran; redirect a Movements recuerda `product`, `store`, `movement`, `bin` y `lot` (query y precarga UI) | LotMovementTest | P0 |
| G10 | Entrada/InternalReturn flag on con `new_lot_code`: crea lote (o restaura trashed mismo id/histórico) y línea `qty>0` en misma transacción; si validación falla no crea ni lote ni línea; `StockTotal` cuadra; redirect con `lot` | LotMovementTest | P0 |
| G11 | InternalReturn DI (signo suma) con flag on exige lote igual que Sum | LotMovementTest | P1 |
| G12 | Flag on Subtract con `lot_id`: resta solo ese lote; permite descubierto negativo en ese lote (`3 − 5 = −2`); no toca otros; `StockTotal` cuadra | LotMovementTest | P0 |
| G13 | Flag on Transfer con `lot_id`: resta lote en origen y suma el mismo lote en destino; permite negativo en origen elegido; no toca otros lotes; `StockTotal` en ambos almacenes | LotMovementTest | P0 |
| G14 | Flag on Subtract/Transfer sin `lot_id`: FIFO actual sobre lotes vivos; reparte 6+4; traspaso hereda códigos origen→destino | LotMovementTest | P0 |
| G15 | FIFO ignora trashed: lote con histórico vaciado y borrado no recibe líneas; si no hay vivos en ámbito, fallback usa último vivo del producto o crea/restaura `1` sin tocar trashed | LotMovementTest | P0 |
| G16 | Fallback flag on: si existen lotes vivos (aunque sin saldo en el almacén) usa `lastCreatedOrStartup` (último vivo, no `1`); si no hay ningún vivo crea/restaura `1` y la línea va a `1` | LotMovementTest | P1 |
| G17 | Actions directas (`RecordStock`/`TransferStock`): mismas reglas flag on/off, mutua exclusión, `lot_id` validado, `new_lot_code` con permiso `lots.create` (sin permiso → `AuthorizationException`, no excepción 500/422), restore; llamadas internas bootstrap intactas | LotMovementTest | P0 |
| G18 | V-01: `StockTotal` por almacén = suma de últimos `result` por lote tras entrada, salida, traspaso y lote elegido; `balance` de sublíneas y consolidado coinciden; descubierto negativo coherente | LotMovementTest + LotTest | P0 |

## H. i18n, arquitectura y calidad

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| H01 | Nuevas claves i18n en `es`, `en`, `ca`, mismo conjunto, orden A–Z; `I18nJsonTest` verde; claves usadas en UI/errores | Arch | P0 |
| H02 | `EntityCompletenessTest`: quitar excepción `Lot`; exigir Policy/Factory/StoreLotRequest/LotTableRequest/LotResource/LotController/test/types/Index (y Create page); **sin** exigir UpdateLotRequest (no hay Edit/Update) | Arch | P0 |
| H03 | UI: Create página Lotes; Index ServerTable+sublines; History reutilizada; Movements selector/crear condicional; sin `RecordEditLayout` ni columnas extra; flags ocultan acciones | LotCrudTest / LotMovementTest | P1 |
| H04 | Sin scope creep: no rutas/UI de patrones de lote, no `stocks.lots.edit/update`, no migración nueva, no `stocks.lot_id` nullable, no columna lote en histórico de producto | Arch + LotCrudTest | P0 |
| H05 | Calidad: `pint --test`, `phpstan analyse` (nivel repo), ESLint/Prettier si aplica, `openspec validate`; suites Inventory + Architecture + ProductStockFlags verdes | CI/local | P0 |
| H06 | E2E §4 N/A: sin tests Browser nuevos ni tasks 40 | tasks/design review | P2 |

## I. Tests existentes a adaptar (sin relajar seguridad/tenancy)

| Test actual | Cambio necesario | Motivo |
|---|---|---|
| `LotTest` «no hay rutas ni pantallas de CRUD de lote» | Reescribir: ahora existen rutas/UI de Lotes; seguir comprobando que no hay CRUD de **patrones** | Contrato nuevo |
| `LotTest` «el puesto no pide lote ni muestra el código 1» | Mantener flag off sin selector y `lot_id` prohibido; adaptar asserts de código fuente que buscaban `lot_id`/`lote` (la UI ahora contiene selector condicional) | Flag on añade UI |
| `LotTest` «batch_management verdadero tampoco pide lote» | Reescribir: flag on ahora exige lote; sin lote error `lot_id`; con `lot_id`/`new_lot_code` funciona; props selector | Contradice D7 |
| `LotTest` «rechaza alta manual del código 1» | Llamada directa `CreateLot` con producto flag false: poner producto flag true o validar excepción de flag; conservar rechazo del código `1` y mensaje | D5 exige flag true en alta manual |
| `StoresModuleAccessTest` | Lista exacta `['stores','inventory','lots']`; perms `lotsPermissions`; menú/href Lotes; manager recibe lots.*; guest 0 | Seeder/menú |
| `InventoryTest` | Listas exactas seeder/menú con `lots` | Seeder/menú |
| `StoreMapContractTest` | Permitir prefijo `admin/stocks/lots` junto a stores/inventory; mantener prohibiciones de canvas/patterns | Nuevas rutas |
| `tests/Architecture/EntityCompletenessTest.php` | Caso `Lot`: exigir artefactos CRUD sin `UpdateLotRequest`; no excepción de "sin HTTP/UI" | Lote pasa a CRUD |
| `InventoryTesting.php` | `ensureStocksCatalog` crea `lots`; `lotsPermissions()`; `actingLotsUser()` | Helpers |

Verificar además `ProductStockFlagsTest` (sigue sin `batch`/`stocks.kardex`), `StockHistoryTest`,
`StockMovementsTest`, `StockEntryTest`, `InventoryTest`, `StockTest` y
`LotTest` en verde; actualizar solo lo que contradiga el contrato, nunca borrar
aserciones de seguridad/tenant/V-21.

## J. Trazabilidad spec → tests

| Capability / requisito | Tests |
|---|---|
| `inventory-lots` Functionality y menú | A01–A08 |
| `inventory-lots` Rutas de Lotes | B01–B03, H02, H04 |
| `inventory-lots` Listado por producto con sublíneas | C01–C12 |
| `inventory-lots` Endpoint de sublíneas | C06–C11, B06, B13 |
| `inventory-lots` Alta manual de lote vacío | D01–D12, B07, B16 |
| `inventory-lots` Código de lote case-insensitive | D04–D11, G08 |
| `inventory-lots` Ver lote es su histórico | B09–B11, F01–F04, C12 |
| `inventory-lots` Borrar solo lotes vacíos | E01–E09, C10 |
| `inventory-lots` Aislamiento y módulo | B03, B12–B19, C11, D10, E09, F04 |
| `inventory-stock-lots` Maestro/nacimiento | D02, G09–G11, A01 |
| `inventory-stock-lots` Lote 1 oculto/visible/restore | D06, E07, G10, G15–G16, LotTest adaptado |
| `inventory-stock-lots` Asignación oculta en el puesto | G04–G08, G17 |
| `inventory-stock-lots` FIFO con y sin lote elegido | G12–G16, G18 |
| `inventory-stock-lots` Lote vacío en todos los almacenes | E03–E05, C10 |
| `inventory-stock-entry` Alta manual | B19–B20, G01–G18 |
| `inventory-stock-movements` Almacenes y selector | G01–G03, G09–G10 |
| `inventory-stock-movements` Recordar lote | G01, G09–G10 |
| `inventory-stock-history` Columnas y histórico lote | F01–F05 |
| `stocks-module` Module/Functionalities/rutas | A01–A08, B01–B03 |
| `catalogue-product-stock-flags` Sin CRUD en Catalog | H04 + `ProductStockFlagsTest` |

## Registro Gate B (test-hardening) — 2026-12-30

- [x] **Suite ejecutada**
  - Foco Lotes: `LotCrudTest.php` + `LotMovementTest.php` → **51 passed**;
    sin tocar código de negocio.
  - Suite final Inventory + `ProductStockFlagsTest` (tras los tests nuevos):
    **368 tests, 368 passed, 2331 assertions**.
  - Suite amplia: `tests/Feature/Inventory` + `tests/Architecture` +
    `ProductStockFlagsTest` → **382 tests, 377 passed, 2357 assertions, 5
    failed**. Los 5 fallos son deuda **baseline ajena al change**:
    `ArchitectureTest` (3: `env` en `CatalogConstructionDemoSeeder`, modelos
    sin `BelongsToCompany`, controllers con `DB`) y `EntityCompletenessTest`
    (2: artefactos ausentes de `CompanyAccount`, `CustomerProductPrice`,
    `WorkCalendar`, `ProductDoc`, etc.). El caso `Lot` de
    `EntityCompletenessTest` sí queda cubierto sin exigir `UpdateLotRequest`.
  - A04: `PlatformRolesTest` verde (incluye guest local con 0 permisos);
    `CompanyRolesTest` (1 test) falla por baseline en el `POST`
    `admin.companies.store` (403, ficheros no tocados por Lotes).
  - Calidad: `pint --test` OK; `phpstan analyse` 0 errores;
    `openspec validate c2026-12-30-inventory-lots-crud` válido.
    `npm run typecheck` / `npm run lint` con errores preexistentes en pantallas
    ajenas; ninguna en `Lots/*`, `History.tsx`, `Movements.tsx` ni
    `InventoryMovementForm.tsx`.

- [x] **Huecos respecto a matriz**
  - Cerrados con tests nuevos/ampliados: D03 (producto sin
    `batch_management`/sin `stock_management`/trashed/ausente), D04 (vacío,
    espacios, acentos, `.`, `/`, `1`-char, 50/51, `-1`, `_1`, `10`), D10
    (restore no cruza producto/company), D11 (`QueryException` unique →
    `ValidationException` en `code`), D12 (validación directa de `CreateLot`
    y bootstrap), E02 (borrado con histórico y saldo 0 conserva líneas), E06/
    F04 (history/table de lote trashed 404), E08 (`DeleteLot` directo vacío y
    no vacío), E09/B08 (borrar con `lots.delete` sin `lots.view`), B07 (POST
    store sin `lots.create` 403), C05 (filtros/orden tabla padre), C09
    (location Inactive, exclusión trashed, orden), C10 (`can_delete` +5/−5,
    negativo, vacío, sin permiso), F03 (filtros y orden del histórico de lote),
    G02 (excluye lote trashed), G03 (producto trashed/sin stock), G07
    (`lot_id` ajeno/trashed/otro producto/inexistente), G08 (`new_lot_code`
    formato/trim/`1`/duplicado CI/`QueryException`/403), G11 (DI exige lote),
    G12/G13 (salida y traspaso por HTTP con `lot_id` y negativo), G17
    (Actions directas: salida/traspaso con `new_lot_code`/`lot_id` inválido),
    H01 (claves i18n usadas presentes en `es/en/ca`), H03 (contrato de fuente
    UI Index/Create/History/form).
  - Sin huecos P0/P1 abiertos dentro del change.

- [x] **Tests añadidos/ajustados**
  - `tests/Feature/Inventory/LotCrudTest.php`: ampliados casos D03/D04/D10/
    D11/D12, E02/E06/E08/E09, B07/B08, C05/C09/C10, F03/F04 y H01/H03; nuevo
    caso de restore entre productos/companies y de `QueryException` con
    listener `eloquent.creating: Lot`.
  - `tests/Feature/Inventory/LotMovementTest.php`: ampliados G02/G03/G07/G08/
    G11/G12/G13/G17 (validación HTTP de `lot_id`/`new_lot_code`, `QueryException`
    unique, salida/traspaso HTTP con lote y negativo, reglas en Actions
    directas).
  - `LotCrudTest`/`LotMovementTest` en verde de forma aislada tras los cambios.

- [x] **Riesgos abiertos / devoluciones**
  - **Sin devoluciones a 20 por reglas de negocio**: revisión de controller,
    Actions, requests, policy, allocator y UI coincide con D1–D9 y specs; no
    se cambió código de producción en Gate B.
  - Deuda baseline (no causada por Lotes, no ampliar alcance aquí):
    1) `ArchitectureTest` (3 fallos) y `EntityCompletenessTest` (2 fallos) en
       entidades/módulos ajenos.
    2) `CompanyRolesTest` primer caso con 403 baseline en creación de company;
       A04 queda respaldado por `PlatformRolesTest`.
    3) `npm run typecheck` y `npm run lint` con errores/warnings preexistentes
       en pantallas ajenas.
  - Pendiente: informe de 25-architecture-review (no disponible aún); Gate C
    no puede cerrarse sin él.
  - **Dictamen Gate B: OK para el alcance de Lotes**, con las salvedades
    baseline anteriores. No archivar ni commitear desde Gate B.
