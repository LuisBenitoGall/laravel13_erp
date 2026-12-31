# Design

## Context

Ver proposal.md — Why. Brief:
`docs/prompts/c2026-12-30-inventory-lots-crud.md`.
`Lot` ya persiste; Policy hoy usa
`inventory.*` y no hay HTTP de lote. El
puesto asigna por detrás. El POST del
puesto prohíbe hoy `lot_id` y `lot_code`.

E2E §4: **N/A**.

Huecos del brief cerrados aquí: slug
`lots`; rutas `/admin/stocks/lots*`;
`lots.update` provisionado sin Edit;
crear lote en el puesto exige
`inventory.create` y `lots.create`.
Gate A (2026-12-30) cierra código CI,
vacío por almacén y contrato HTTP.
Segunda pasada: FIFO solo lotes vivos,
guest sin seed y precisiones de Index
y errores.

## Goals / Non-Goals

**Goals:**

- Functionality `lots` + CRUD visible.
- Lotes vacíos; cantidad solo por kardex.
- Selector en el puesto si hay flag.

**Non-Goals:**

- Patrones, renombrar, FEFO, OT, series.
- Columna lote en histórico de producto.
- Atajo de sublínea al puesto.

## Decisions

### D1 — Functionality y rutas

- Slug `lots`. Labels Lotes / Lots / Lots.
- Menú Stocks: stores, inventory, lots.
- `MenuFunctionalityHref` `lots` →
  `/admin/stocks/lots`.
- Route names (prefijo `stocks.`):
  - `stocks.lots.index` GET `/admin/stocks/lots`
  - `stocks.lots.create` GET `/admin/stocks/lots/create`
  - `stocks.lots.store` POST `/admin/stocks/lots`
  - `stocks.lots.table` GET `/admin/stocks/lots/table`
  - `stocks.lots.products.lots`
    GET `/admin/stocks/lots/products/{product}/lots`
  - `stocks.lots.history`
    GET `/admin/stocks/lots/{lot}/history`
  - `stocks.lots.history.table`
    GET `/admin/stocks/lots/{lot}/history/table`
  - `stocks.lots.destroy` DELETE `/admin/stocks/lots/{lot}`
- Puesto, listado de lotes del producto:
  `stocks.inventory.products.lots`
  GET `/admin/stocks/inventory/products/{product}/lots`
- Sin `/edit`, `PUT` ni `PATCH`.
  `lots.update` se provisiona (R-AUT-07)
  sin ruta, sin UI y sin método
  `update` en `LotPolicy`.
- Alternativa colgar de `inventory.*`:
  descartada (Luis: Functionality nueva).

### D2 — Permisos

- Policy `Lot`: `viewAny` → `lots.view`
  (Index); `view` → `lots.viewAny`
  (histórico); `create` → `lots.create`;
  `delete` → `lots.delete`. Sin `update`.
- Seed: solo manager se puebla
  (`SyncManagerPermissionsForCompany`,
  los 5). La plantilla guest local y
  de plataforma SHALL permanecer vacía
  (`CompanyRolesTest` /
  `PlatformRolesTest`: 0 permisos).
  No tocar el seed guest.
- Matriz guest recomendada (ficha /
  actores de test con permisos
  explícitos): `lots.view` +
  `lots.viewAny`. No es seed.
- Histórico de lote exige `lots.viewAny`
  (detalle; no hay Show). Distinto del
  histórico de producto (`inventory.view`)
  porque Ver es el detalle del lote.
  Alternativa `lots.view`: descartada
  (kernel: `.viewAny` = detalle).
- Index props `can`: `create`, `delete`,
  `viewAny` salen del controller
  (`usePermissions` solo oculta).
- Sublíneas Index: `lots.view`.
- Puesto listado de lotes:
  `inventory.create` + `module:stocks`.
  Un actor con `inventory.create` y sin
  `lots.view` MAY elegir lote.
- Crear lote en el puesto: también
  `lots.create`. Sin ese permiso → 403
  HTTP, no 422. Elegir `lot_id` no
  exige `lots.create`.
- Puesto Inertia: `product.batch_management`,
  `context.lot_id`, `can.create_lot`.

### D3 — Listado expandible

- Index = `<ServerTable>` grano producto.
- Query: company de sesión,
  `batch_management` true,
  `stock_management` true, producto no
  soft-deleted. Incluye producto sin
  lotes. Sin flag o trashed: fuera.
- Columnas padre: `product_name`,
  `product_ref` (`ref` o `manual_ref`),
  `lots_count` (solo lotes vivos, no
  trashed). Filtros header:
  `product_name`, `product_ref`. Sort:
  `product_name` (default asc),
  `product_ref`, `lots_count`.
- Expandir fila: GET
  `stocks.lots.products.lots`. JSON:
  `{ "data": [ { "id", "code",
  "created_at", "balance", "locations",
  "can_delete" } ] }`.
  - `created_at` ISO; UI con
    `DATE_FORMATS` del locale.
  - `balance` decimal cantidad, escala 3
    (suma company).
  - `locations`:
    `[ { "store_id", "store_name",
    "balance" } ]` almacenes no
    soft-deleted con saldo de lote ≠ 0.
    Incluye almacén Inactive (el saldo
    sigue ahí). Orden: `store_name` asc,
    `store_id` asc. Sin celdas.
  - `can_delete`: true solo si D8 vacío
    y el actor tiene `lots.delete`.
  - Sublíneas orden: `LOWER(code)` asc,
    luego `id`. Sin especializar el
    literal `1` frente a `01` o `-A`.
    `LOWER` evita divergencia
    SQLite/MySQL.
- Producto ajeno, trashed, sin
  `stock_management` o sin
  `batch_management` → 404.
- Acciones sublínea: Ver si
  `can.viewAny` de las props de página
  (no viaja en el JSON de sublíneas);
  Eliminar si `can_delete`. Sin Edit.
- Las sublíneas no son un segundo
  ServerTable paginado.
- Alternativa Index plano de lotes:
  descartada (Luis: por producto con
  sublíneas).

### D4 — Saldo, vacío y ubicaciones

- Saldo de lote en un almacén = `result`
  de su última línea allí.
- Saldo company = suma de esos `result`.
- Vacío: ver D8 (todos los almacenes a 0).
- Ubicaciones: D3. Lote sin líneas:
  saldo `0.000`, `locations` `[]`.

### D5 — Código y unique

- Guardar el código **tras trim**, con
  el case informado. No normalizar a
  minúsculas.
- Semántica **case-insensitive**:
  `L-1` y `l-1` son el mismo código
  en la misma company + producto.
- Por qué: MySQL de CI usa
  `utf8mb4_unicode_ci` (unique ya es
  CI). SQLite de test local es CS por
  defecto. Comparar con `LOWER(code)`
  evita que un test SQLite acepte un
  duplicado que MySQL rechazaría, o
  al revés un 500 por unique.
- Validar unique CI en FormRequest
  **y** en `CreateLot` dentro de la
  transacción, por company + producto:
  - vivo con mismo `LOWER(code)` →
    `ValidationException` en `code`;
  - soft-deleted mismo company +
    producto + `LOWER(code)` →
    restaurar ese `Lot` (mismo id,
    `created_at` e histórico);
  - otro company u otro producto no
    colisiona;
  - `QueryException` de unique →
    `ValidationException`, nunca 500.
    CRUD: campo `code`. Puesto:
    campo `new_lot_code`.
- CreateLot manual valida también:
  producto de la company de sesión,
  `batch_management` true,
  `stock_management` true, no trashed,
  regex `^[A-Za-z0-9_-]{1,50}$` tras
  trim, distinto de `1` (el `1` es
  reservado en cualquier case: solo
  el literal `1` de un carácter;
  `01` sí es válido).
- Bootstrap `systemBootstrap` del `1`:
  si existe `1` soft-deleted del
  producto, restaurarlo; no insertar
  otro.
- Unique MySQL con `deleted_at`:
  descartado (NULLs).
- Código inmutable. Columna sigue
  `string`; el tope 50 es validación.

### D6 — Alta y cantidad

- CRUD Create: props `products`
  `[{id, name, ref}]` elegibles
  (company, flags, no trashed). POST
  valida `product_id` + `code`. Éxito:
  redirect `stocks.lots.index` + flash
  success. Errores: `product_id`,
  `code`.
- Puesto entrada / InternalReturn
  (`y`, EM/DI según signo de suma):
  exactamente uno de `lot_id` o
  `new_lot_code`. Nace el lote (D5) y
  la línea `qty > 0` en el mismo gesto.
- Sin flag: CreateLot de arranque `1`
  como hoy (con restore D5).
- OT: mismo contrato de movimiento;
  no se implementa.

### D7 — Puesto

- Flag off: sin selector; reglas
  actuales (`1` / último creado / FIFO).
  `lot_id` y `new_lot_code` prohibidos.
- Flag on, Sum e InternalReturn:
  exactamente uno de `lot_id` /
  `new_lot_code`. Ambos o ninguno →
  error en `lot_id`.
- Flag on, Subtract y Transfer:
  `lot_id` opcional; `new_lot_code`
  prohibido. Sin `lot_id`: FIFO.
  Con `lot_id`: acotar a ese lote;
  descubierto negativo en ese lote.
  Traspaso: destino hereda el mismo
  lote.
- FIFO (salida/traspaso sin `lot_id`)
  SHALL considerar solo lotes vivos
  (`lots.deleted_at` null). El
  fallback de descubierto SHALL NOT
  usar un lote trashed. Fallback =
  `lastCreatedOrStartup`: si existe
  algún lote vivo del producto
  (aunque no tenga saldo en ese
  almacén), usa el último lote vivo
  creado; solo si el producto no
  tiene ningún lote vivo crea o
  restaura el `1`. No restaurar el
  `1` si hay otros lotes vivos. Con
  flag on, ese `1` queda como lote
  vivo normal (CRUD/selector).
- `lot_code` sigue prohibido.
- `lot_id`: exists, company, no
  trashed, mismo `product_id`.
- `new_lot_code`: mismas reglas D5.
  Errores de formato, `1`, duplicado
  vivo y unique SHALL reportarse en
  `new_lot_code`, no en `code`.
- Mutua exclusión y flags se aplican
  también en `RecordStock` /
  `TransferStock` (llamada directa).
- Listado puesto:
  GET `stocks.inventory.products.lots`
  → `{ "data": [ { "id", "code" } ] }`,
  lotes vivos del producto, orden
  `LOWER(code)` asc, luego `id`.
  Auth `inventory.create`.
  Producto ajeno / trashed / sin
  `stock_management` o sin
  `batch_management` → 404.
- Tras Guardar: redirect al puesto
  recordando producto, almacén, tipo,
  celda y query `lot`. La UI precarga
  el selector.

### D8 — Borrado

- Vacío **solo** si el saldo del lote
  es 0 en **todos** los almacenes
  (equivale a `locations` vacías).
  Neto company 0 **no** basta: +5 en A
  y −5 en B **bloquea** el borrado.
  Cualquier almacén con saldo ≠ 0
  (incluido negativo) bloquea.
- `DeleteLot`: `lots.delete`, lock del
  lote, recálculo de saldo por almacén
  dentro de la transacción, solo soft
  delete. Sin force delete.
- Segundo DELETE o lote ya trashed →
  404.
- Saldo ≠ 0 en algún almacén:
  `DeleteLot` lanza
  `ValidationException` en `lot`.
  HTTP Inertia: redirect atrás con
  error de sesión en `lot`. Test:
  `assertSessionHasErrors('lot')` y
  el lote sigue vivo. La UI muestra
  el error. No usar `lot_id`, `code`
  ni `delete`. Llamada directa a la
  Action: misma `ValidationException`.
- Éxito: redirect Index + flash
  success; la UI recarga tabla y
  sublíneas.
- Un lote borrado con histórico
  (saldo 0 en todos los almacenes)
  SHALL NOT reaparecer en FIFO ni
  en el fallback de descubierto.
- Lote `1` vacío MAY borrarse. Luego
  una entrada con flag off SHALL
  restaurar el mismo `Lot` (id e
  histórico) vía bootstrap, sin fallar
  el unique.
- `stocks.lot_id` restrict: no hard
  delete si hubo líneas.

### D9 — Histórico de lote

- Reutilizar página History de
  Inventario, Resource y
  `InventoryHistoryTableRequest`
  (filtros fecha, almacén, tipo,
  celda). Query por `lot_id`.
- Props: `lot` `{id, code}`,
  `product` `{id, name}`, `can`.
- Route names D1. Permiso
  `lots.viewAny`. Lote ajeno o
  trashed → 404.
- Histórico de producto intacto, sin
  columna lote.

## Excepciones a standards

- Listado de Lotes: Index padre =
  `<ServerTable>`. Sublíneas
  desplegables no son ServerTable
  paginado (`frontend.md` §3). Motivo:
  Luis pidió producto + sublíneas.

## Risks / Trade-offs

- [SQLite CS vs MySQL CI] →
  `LOWER(code)` en validación y restore.
- [Sublíneas fuera de Tabulator] →
  endpoint JSON por producto.
- [Borrar lote con histórico] → soft
  delete; restore al recrear código.
- [+5/−5 neto 0] → D8 bloquea delete.
- [Flag on sin lotes] → entrada obliga
  a crear o el CRUD previo.
- [Salida con lote y stock en otro] →
  negativo permitido, como hoy.
- [FIFO sobre stocks sin filtrar
  `lots.deleted_at`] → D7: solo
  lotes vivos; fallback nunca
  trashed.

## Migration Plan

- Sin tabla nueva. Alta Functionality
  `lots`, menú, rutas, pantallas.
- Ajustar Policy `Lot` a `lots.*`.
- Sin `migrate:fresh`.
- Rollback: quitar Functionality,
  rutas y UI; maestro y kardex quedan.

## Open Questions

Ninguna. Luis confirmó el 2026-12-30:
histórico `lots.viewAny`; `locations`
incluye Inactive; Create con props de
productos; Delete redirect + flash;
`01` válido; proposal alineada.
Segunda pasada Gate A cierra FIFO
vivos, guest sin seed, rechazo Delete
en `lot` y orden `LOWER(code)`.
Luis confirmó clave `lot` y fallback
`lastCreatedOrStartup` (último vivo;
`1` solo si no hay ningún vivo).

Recordatorios: patrones; renombrar
`1`; caducidad/FEFO; CTA Configuración.
