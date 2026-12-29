Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-24-inventory-stock-inventory
Origen: informe 25-architecture-review (**RETURN TO IMPLEMENTATION**).
Este apply cierra **todos** los hallazgos del 25 de este change:
  2 HIGH + 3 MEDIUM + los LOW de UI/tests. El LOW de living specs
  **no** entra: el sync canónico es de 30-archive.
No reabrir Functionality, menú, D1–D6, candado de negocio, i18n
  Celda/Cel·la/Bin, guest solo Index, ni NonGoals (sin histórico,
  sin alta, sin `x`, sin StockTotal).
Contrato: `openspec/changes/c2026-12-24-inventory-stock-inventory/`
Si este prompt y los artefactos chocan, **mandan los artefactos**
  (D1 slug `inventory` + URIs `/admin/stocks/inventory*`;
  D2 `inventory.view` Index / `inventory.viewAny` detalle;
  tab Existencias = `stores.viewAny`; D3 último `result` /
  suma con signo; D4 ServerTable; D5 candado ≠ 0; D6 UI Celda).
No reescribas proposal.md, design.md ni specs del change.
No toques `openspec/specs/` living.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.
PHP de Laragon: `C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe`.
Pest: **un fichero por comando**. No lances varios paths a la vez.

## Contexto

Oleada 7 ya consulta existencias: Index producto+almacén, Show
RO, tab Existencias, cantidad en celdas, candado Inactive.

Pest de contraste del 25 (todos verdes; el 25 **no** cubría los
HIGH porque sqlite oculta el 500 de MySQL y no había Feature de
soft delete):

- `InventoryTest` 20; `InventoryStockBalanceTest` 3
- `StoresModuleAccessTest` 20; `StoreBinHttpTest` 9
- `StoreMapContractTest` 4; `StoreTest` 21; `StockTest` 18
- `AdminUriPrefixTest` 3
- PHPStan 0; Pint dirty OK
- Rutas Inventario bajo `/admin/stocks/inventory*` + `module:stocks`

Evidencia 25 (no reabrir el diagnóstico):

1. Tras `DeleteProduct`, `GET /admin/stocks/inventory/table`
   sigue devolviendo la fila con `product_name: null`;
   `GET .../inventory/{product}/{store}` → 404.
2. Tras `DeleteStore`, el Index lista `store_name: null` y el
   Show → 404.
3. `StoreStockTableRequest` whitelist `product_name` y
   `quantity`. Query unmapped = `select stocks.*` + join
   `products`. MySQL local: `ORDER BY product_name|quantity`
   → `SQLSTATE 42S22 Unknown column`. Sqlite de test devolvió
   200: **no uses sqlite como prueba de este HIGH**.
4. Header filter `product_name=NOMATCH` en Index y en
   `stores.stock.table` sigue `total: 1` (whitelist solo
   `search`).

Hallazgos a cerrar (todos obligatorios en este apply):

1. **HIGH** — SoftDeletes: Index y Existencias no listan
   producto/almacén/celda borrados; toda fila listada abre
   detalle.
2. **HIGH** — Existencias sin mapa: sort por columnas UI
   (`product_name`, `quantity`) responde 200 en MySQL.
3. **MEDIUM** — Header filters y sort alineados con las
   columnas visibles de cada ServerTable de este change
   (`frontend.md` §3.2 + whitelist `TableRequest`).
4. **MEDIUM** — V-21 recorre las URIs HTTP nuevas de
   Inventario y el table de Existencias.
5. **MEDIUM** — Cantidad por celda sin `selectSub`
   correlacionado por fila.
6. **LOW** — Toggle de celda muestra el 422 del candado.
7. **LOW** — Título del Show interpola el nombre de producto.
8. **LOW** — Tests: guest `inventory.table`; candado saldo
   negativo; R-TEN-05 en `show.table` y `stores.stock.table`.

Fuera de este apply: rojo preexistente de
`EntityCompletenessTest` ajeno a `Stock`. No añadir guarda de
stock en `DeleteProduct` / `DeleteStore`. No bloquear el
borrado de catálogo. El kardex inmutable se queda.

## Qué hacer

### 1. SoftDeletes en lecturas de existencias (HIGH — obligatorio)

Causa: `join` SQL a `products` / `stores` / `store_bins` **no**
aplica el global scope SoftDeletes. Eloquent `with()` sí, por
eso el resource pinta nombre nulo y el route binding del Show
hace 404.

En `app/Domains/Inventory/Support/StockBalance.php` (y en
cualquier query de este change que haga `join` a esas tablas):

- Toda lectura de **listado de existencias** SHALL excluir
  filas cuyo producto, almacén o celda esté soft-deleted.
- Aplicar `whereNull('….deleted_at')` en el join (patrón ya
  usado en `CustomerProviderController` /
  `ExchangeRateController`) **o** equivalente que deje fuera
  esas filas. El `with()` no basta.
- Superficies mínimas:
  - `indexQuery()` → Index Inventario
  - `storeExistenciasQuery()` unmapped y mapped → tab
    Existencias
  - `productBinQuery()` → Show con mapa (la celda vive;
    `StoreBin` ya usa SoftDeletes en Eloquent; el join a
    producto, si existe, también filtra vivos)
- `latestStoreLine()` puede seguir leyendo kardex; el Show
  de un producto o almacén borrado sigue 404 por binding.
  Lo prohibido es **listar** esa fila.
- Columna cantidad del mapa y candado `binTotal`: siguen
  sumando líneas de kardex de esa celda (histórico
  inmutable). No reabrir `UpdateStoreBinStatus` salvo que
  el join de listado lo exija.

Criterio de aceptación (Feature en `InventoryTest`):

- Setup con saldo ≠ 0. `DeleteProduct` del producto.
  `GET stocks.inventory.table` → esa fila **no** aparece
  (`product_id` ausente; ningún `product_name` null).
- Setup con saldo ≠ 0. `DeleteStore` del almacén.
  `GET stocks.inventory.table` → ninguna fila de ese
  `store_id`; ningún `store_name` null.
- Mismos dos borrados contra `GET stocks.stores.stock.table`
  del almacén (unmapped y, en test aparte o mismo, mapped):
  la fila del producto/almacén borrado no aparece.
- Producto y almacén vivos con saldo ≠ 0 siguen listados
  (regresión del Index actual).

No uses `withTrashed()`. No listes papelera.

### 2. Sort MySQL de Existencias sin mapa (HIGH — obligatorio)

Causa: UI y whitelist ordenan por `product_name` y
`quantity`. La query unmapped no proyecta esos alias.
`TableBuilder::applySorts()` hace `orderBy($field)`. En
MySQL eso es 500. Sqlite de Pest **no** demuestra el arreglo.

En `storeExistenciasQuery()` rama unmapped:

- El SELECT SHALL exponer alias usables en ORDER BY:
  `products.name as product_name` y
  `stocks.result as quantity` (nombres exactos de las
  columnas UI / `StoreStockResource`).
- Conservar `stocks.*` (o columnas que el Resource ya lee:
  `id`, `product_id`, `store_id`, `store_bin_id`, `result`,
  `unit_id`).
- Default sort unmapped puede seguir `products.name` **o**
  pasar a `product_name`; ambos válidos si el sort UI
  funciona.
- Rama mapped ya proyecta `product_name`, `bin_code`,
  `quantity`: no la rompas.

Criterio de aceptación:

- Feature sqlite: `GET stocks.stores.stock.table` de almacén
  **sin** mapa con
  `sort=[{"field":"product_name","dir":"asc"}]` → **200**.
- Igual con `field=quantity` → **200**.
- El JSON sigue trayendo `product_name` y `quantity` con
  escala 3.
- Criterio de código (obligatorio, sqlite no basta): la
  query unmapped selecciona esos dos alias. El 25
  re-probará MySQL; si el alias falta, el HIGH sigue
  abierto aunque Pest sqlite esté verde.
- Mapped: sort `product_name` / `bin_code` / `quantity`
  sigue 200.

### 3. Whitelist ServerTable = columnas UI (MEDIUM — obligatorio)

`frontend.md` §3.2: header filters tipados por columna.
`TableRequest` descarta en silencio cualquier field fuera de
whitelist. Hoy la UI filtra y el backend ignora.

Alinear **whitelist + handlers** con las columnas visibles.
Patrón hermano: `StoreTableRequest` (fields = columnas).
Joins: `filterUsing` / sort sobre la columna SQL real, como
el `search` actual de Inventario.

**Index Inventario** (`Inventory/Index.tsx` +
`InventoryTableRequest` + `InventoryController::table`):

- Columnas UI: `product_name` (string), `store_name`
  (string), `quantity` (number `=`), `unit_name` (sin
  filtro; no inventes filtro de unidad).
- `filterable` SHALL incluir `search`, `product_name`,
  `store_name`, `quantity`.
- `sortable` SHALL incluir `product_name`, `store_name`,
  `quantity` (puedes conservar `result` / `product_id` /
  `store_id` si no estorban).
- Filtro `product_name` like → `products.name`.
  `store_name` like → `stores.name`.
  `quantity` `=` → `stocks.result` (comparar decimal; el
  Resource formatea a 3).
- Sort UI `product_name` → `products.name`;
  `store_name` → `stores.name`;
  `quantity` → `stocks.result`.
  Si eliges alias en el SELECT, ORDER BY del alias también
  vale en MySQL.

**Show celdas** (`Inventory/Show.tsx` +
`InventoryBinTableRequest`):

- Columnas: `code` (string, ya filtrable), `quantity`
  (number). Añadir `quantity` a `filterable`. Sort
  `quantity` ya está.

**Tab Existencias** (`StoreStockPanel.tsx` +
`StoreStockTableRequest` + `StoreStockController`):

- Unmapped UI: `product_name`, `quantity`, `unit_name`
  (unidad sin filtro).
- Mapped UI: `product_name`, `bin_code`, `quantity`.
- `filterable` SHALL incluir `search`, `product_name`,
  `quantity` y, en mapped, `bin_code`.
- Unmapped: filtro/sort `product_name` y `quantity` sobre
  los alias del §2 (o columnas SQL equivalentes). Un
  `where product_name` sin alias en unmapped también es
  500 MySQL: el filtro y el sort usan el mismo SELECT.
- Mapped: filtros sobre los alias del `fromSub`.

**Listado celdas de zona** (`Bins/Index.tsx` +
`StoreBinTableRequest`):

- Añadir `quantity` a `filterable`. Sort `quantity` ya
  está. El `selectSub`/`join` de cantidad debe permitir
  `where quantity = ?` (alias o having). Feature: filtro
  quantity de una celda vacía (`0` / `0.000`) la encuentra;
  filtro de un valor que no existe → total 0.

Criterio de aceptación Feature (mínimo):

- Index: filtro `product_name` like un nombre que no
  existe → `total: 0`. Filtro del nombre real → solo esa
  fila. Sort `product_name` desc → 200 y orden coherente
  con dos productos.
- Index: filtro `quantity` `=` al saldo formateable de
  una fila → esa fila; otro valor → total 0.
- Existencias unmapped: filtro `product_name` inexistente
  → `total: 0`. Sort `product_name` y `quantity` → 200.
- Show table: filtro `quantity` de la celda con saldo →
  esa celda.
- Search global (`search`) de Index y Existencias sigue
  funcionando.

No cambies `ServerTable.tsx`. No quites `headerFilterKind`
de la UI para “arreglar” el filtro.

### 4. V-21 en todas las URIs nuevas (MEDIUM — obligatorio)

Hoy `dataset('inventory routes')` solo tiene `index` y
`table`. Task 6.3 y spec stocks-module: rutas
`/admin/stocks/inventory*` y el gate `stocks`.

En `InventoryTest`:

- Ampliar el dataset de Inventario a:
  - `stocks.inventory.index`
  - `stocks.inventory.table`
  - `stocks.inventory.show` (hace falta producto+almacén
    con línea de stock; 200 con capas+permiso)
  - `stocks.inventory.show.table` (almacén con mapa +
    línea; 200 con capas+permiso)
- Los `it` V-21 actuales (no autorizado, Inactive, sin
  `inventory.view`, capas+permiso, Optional apagado)
  SHALL usar ese dataset.
- Show / show.table con capas+permiso: el actor necesita
  `inventory.viewAny` (si el dataset usa
  `actingInventoryUser` completo, ya lo tiene).
- Añadir V-21 de `stocks.stores.stock.table` (Functionality
  stores, permiso de detalle `stores.viewAny`): módulo
  `stocks` no autorizado / Inactive / Optional apagado /
  sin permiso → 403; capas+permiso → 200. Puede vivir en
  `InventoryTest` o `StoreTest`.
- Plantilla: `docs/standards/templates-backend.md` §13.
- `stocks` es Optional: “apagado” =
  `DisableModuleForCompany`. Inactive = capa catálogo.

No hace falta reescribir el V-21 ya verde de stores Index.

### 5. Cantidad por celda sin subquery por fila (MEDIUM — obligatorio)

Hoy `productBinQuery()` y `StoreBinController::table()`
hacen `selectSub` correlacionado de `signedQtySql` por
celda. El 25 lo marcó MEDIUM de rendimiento.

Sustituir por **un** agregado set-based (join + `GROUP BY`
`store_bins.id`, o `leftJoinSub` agrupado por
`store_bin_id`) reutilizando `StockBalance::signedQtySql()`.

Criterio:

- Misma semántica D3: `s`/`y` suman, `r` resta; celda
  vacía en el mapa = `0.000`; Show Inventario oculta
  saldo de celda 0; Existencias mapped oculta 0.
- `InventoryStockBalanceTest` y los Feature de detalle /
  bins / Existencias siguen verdes.
- En `StockBalance` y `StoreBinController` no queda
  `selectSub` de cantidad por celda.
- `whereColumn` + `SUM` por fila cuenta como el mismo
  hallazgo: no vale renombrar `selectSub`.

Sin migración. Sin índice nuevo.

### 6. Toast del candado (LOW — obligatorio)

`Bins/Index.tsx` `onToggle` llama `patchJson` y, si 422,
`ServerTable` revierte el switch y traga el error. El
usuario no ve `celda_con_stock_no_desactivable`.

- En error de `patchJson`, `toast` con el mensaje HTTP
  (`HttpJsonError.message` de `@/lib/http`, primer error
  Laravel) y **rethrow** para que el toggle revierta.
- No recargar ni remontar ServerTable (R-FE-10).
- i18n: la clave PHP ya existe en es/en/ca; el toast usa
  ese mensaje, no un literal.

### 7. Título del Show (LOW — obligatorio)

`Show.tsx` pasa `titleKey="inventario"` y
`titleParams={{ name: product.name }}`. La clave
`inventario` es el rótulo de menú y **no** interpola
nombre. `RecordSummary` solo subraya si hay `<name>`.

- **No** cambies el texto de la clave `inventario` (menú).
- Añade clave nueva es/en/ca, p. ej.
  `inventario_detalle`:
  ES `Inventario <name>{{name}}</name>`
  EN `Inventory <name>{{name}}</name>`
  CA `Inventari <name>{{name}}</name>`
- `Show.tsx` usa esa clave + `titleParams.name`.
- Claves nuevas en los tres JSON, orden A–Z (R-FE-05).

### 8. Huecos de test (LOW — obligatorio)

En `InventoryTest` (o donde ya viva el caso hermano):

- Guest con solo `inventory.view`: `GET stocks.inventory.table`
  → 200; `GET stocks.inventory.show` sigue 403.
- Candado: celda con saldo **negativo** ≠ 0 → PATCH
  Inactive 422; status sigue Active. El caso positivo ya
  existe.
- R-TEN-05: company A no obtiene 200 al pedir
  `stocks.inventory.show.table` ni
  `stocks.stores.stock.table` de producto/almacén de B
  (404 de binding tenant o 403; nunca datos de B).

### 9. Tasks

En `openspec/changes/c2026-12-24-inventory-stock-inventory/tasks.md`:

- No desmarcar 1.1–7.2.
- Añadir bloque 8 (correcciones 25):

```
## 8. Correcciones 25

- [ ] 8.1 SoftDeletes: Index y Existencias omiten
      producto/almacén/celda borrados — Feature
- [ ] 8.2 Existencias unmapped proyecta `product_name` y
      `quantity`; sort 200 — Feature + SELECT con alias
- [ ] 8.3 Whitelist header filter/sort = columnas UI
      (Index, Show celdas, Existencias, bins zona)
- [ ] 8.4 V-21 dataset Inventario show + show.table;
      V-21 `stores.stock.table`
- [ ] 8.5 Cantidad por celda set-based; sin `selectSub`
      correlacionado
- [ ] 8.6 Toast candado; título Show con nombre;
      tests guest table / candado negativo / R-TEN-05
      tables
- [ ] 8.7 Pint dirty + PHPStan + suites de § Verificación
```

Marcar `[x]` solo con evidencia.

## Verificación

Pest **un fichero por comando**:

```text
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/InventoryTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/InventoryStockBalanceTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoresModuleAccessTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoreBinHttpTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoreMapContractTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoreTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StockTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Architecture/AdminUriPrefixTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Architecture/I18nJsonTest.php
```

Pint dirty + PHPStan sobre PHP tocado.

Grep / asserts de cierre:

- Queries de listado de existencias: `deleted_at` filtrado
  en joins a `products` / `stores` / `store_bins`.
- Query unmapped de Existencias: selecciona
  `product_name` y `quantity`.
- `InventoryTableRequest` filterable incluye
  `product_name`, `store_name`, `quantity`.
- `StoreStockTableRequest` filterable incluye
  `product_name` y `quantity`.
- Dataset V-21 Inventario incluye show y show.table.
- `selectSub` de cantidad: 0 hits en
  `StockBalance.php` y `StoreBinController.php`.
- `Show.tsx` usa la clave de detalle con `<name>`.
- `route:list --path=admin/stocks/inventory` = 4 rutas GET.
- Sin alta, sin histórico, sin `StockTotal`.
- `lang/{es,en,ca}.json` clave nueva presente y orden A–Z.

## Fuera de alcance

- Histórico, alta manual, traspaso `x`, StockTotal, lotes,
  canvas.
- Reabrir Functionality, menú, Policy view/viewAny, i18n
  Celda, candado de regla de negocio (salvo toast).
- Impedir `DeleteProduct` / `DeleteStore` cuando hay stock.
- Cambiar kardex, `RecordStock`, tipos de movimiento.
- Reescribir `ServerTable.tsx`.
- Sync `openspec/specs/` living (30).
- Reescribir proposal.md / design.md / specs del change.
- `migrate:fresh`.
- Archive / E2E 40.
- Arreglar `EntityCompletenessTest` preexistente.
- Inventar filtros de `unit_name`.

## Gate de salida

- [ ] Soft delete de producto o almacén: Index y
      Existencias no listan esa fila; ningún nombre null.
- [ ] Existencias unmapped: SELECT con alias
      `product_name` y `quantity`; sort de ambas → 200.
- [ ] Filtro de cabecera de producto inexistente en Index
      y Existencias → `total: 0`.
- [ ] V-21 cubre show, show.table y `stores.stock.table`.
- [ ] Cero `selectSub` de cantidad por celda.
- [ ] Toast 422 del candado; Show titula con el producto.
- [ ] Tasks 8.1–8.7 `[x]`; suites listadas verdes;
      Pint + PHPStan; sin archive.

Tras esto: nueva sesión **25-architecture-review**
(re-auditoría). Objetivo: APPROVED o APPROVED WITH
OBSERVATIONS sin HIGH abierto. 20 no archiva.
