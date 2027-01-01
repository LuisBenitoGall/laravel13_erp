# Módulo Inventory (Stocks) — almacenes y mapa

> Ficha playbook §1. Changes: `c2026-12-22-stocks-stores` (CRUD Store);
> `c2026-12-22-inventory-store-map-contract` (contrato del mapa);
> `c2026-12-23-inventory-store-zones` (zonas en UI);
> `c2026-12-23-inventory-store-bins` (huecos a mano);
> `c2026-12-23-inventory-store-bin-generator` (generador);
> `c2026-12-23-inventory-store-bin-expand` (ampliar);
> `c2026-12-23-inventory-stock-kardex` (kardex persistible);
> `c2026-12-24-inventory-stock-inventory` (existencias);
> `c2026-12-24-inventory-stock-entry` (alta manual + StockTotal);
> `c2026-12-25-inventory-stock-history` (histórico);
> `c2026-12-26-inventory-stock-movements` (puesto de
> movimientos);
> `c2026-12-26-inventory-movements-layout` (layout
> del puesto);
> `c2026-12-29-inventory-lots` (maestro de lote +
> kardex con lote);
> `c2026-12-30-inventory-lots-crud` (CRUD Lotes +
> selector en el puesto);
> `c2027-01-01-inventory-lots-nested-rows`
> (sublíneas de Lotes dentro del ServerTable).
> Module SaaS slug: **`stocks`**. Dominio PHP: `App\Domains\Inventory`.
> Functionalities: **`stores`** (Almacenes), **`inventory`** (Inventario)
> y **`lots`** (Lotes).
> Plan de oleadas del mapa: `docs/prompts/c2026-12-22-inventory-store-map-oleadas.md`.

## Propósito y alcance

**Entra (CRUD almacenes, archivado):**

- Dominio PHP **Inventory**. Module Optional **`stocks`** + Functionality
  **`stores`** + menú + permisos.
- Entidad **Store** (`stores`): CRUD por company; N almacenes; tipo;
  `featured` ≤1 por (company + tipología); dirección y cubicaje
  opcionales; status; soft delete; `has_map`.
- URIs bajo `/admin/stocks/stores*` (R-URL-01).

**Entra (contrato del mapa, archivado):**

- Opt-in `has_map` (alta = false). StoreZone / StoreBin persistibles.

**Entra (zonas UI, archivado):**

- Edit de almacén con tabs General | Zonas.
- Encender mapa; listar, crear y editar zonas (código, nombre,
  plantilla). Rename de código con cascada a huecos.
- Nested bajo `/admin/stocks/stores/{store}/…`. Permisos `stores.*`.

**Entra (huecos a mano, archivado):**

- Desde la fila de zona: listar, crear por tramos y
  Active/Inactive de huecos de esa zona.
- Código compuesto en servidor; unique en el almacén.
- Nested bajo `/admin/stocks/stores/{store}/zones/{zone}/bins*`.
- Sin editar código, sin borrar, sin Show.

**Entra (generador, archivado):**

- CTA Generar arriba en la página de huecos de una zona.
- Rangos con ancho; preview; persistir si no hay choque.
- Si un código ya existe, no se crea ninguno de la tanda.
- Alta a mano sigue. Tope técnico 2000 (design D5).

**Entra (ampliar, archivado):**

- CTA Ampliar arriba en la página de huecos de una zona.
- Mismos rangos; preview nuevos vs existentes.
- Salta códigos ocupados; crea solo los libres.
- Cero nuevos = error. Generar de la 4 no cambia.

**Entra (kardex persistible, archivado):**

- Catálogo global de tipos en Configuración (Admin) + semilla
  `EM`/`SM`/`TA`/`DI`.
- Línea `Stock` inmutable; saldo de producto+almacén;
  negativo permitido. Hueco según mapa; Inactive no se usa.
- Action para `s`/`r`/`y`. Sin UI de kardex. Sin traspaso `x`.

**Entra (existencias, archivado):**

- Functionality `inventory`, menú Inventario tras Almacenes.
- Index producto+almacén; detalle por celda; tab Existencias;
  cantidad en el listado de celdas. El histórico y el alta
  llegan en oleadas posteriores.
- UI Celda / Cel·la / Bin. Celda con stock no se desactiva.

**Entra (alta manual + StockTotal, archivado):**

- CTA de alta arriba en el Index de Inventario; página Create
  (sustituida por el puesto de movimientos).
- Tipos Active; `s`/`y` suman, `r` resta, `x` traspasa entre
  almacenes. Celda si hay mapa. Sin observaciones.
- `Stock.operation` `s`/`r` para el saldo de celda.
- `StockTotal` producto × almacén al apuntar; sin pantalla.
- Permiso `inventory.create`.

**Entra (histórico, archivado):**

- CTA de histórico en Acciones del Index de Inventario.
- Histórico del producto, todos los almacenes (como v1).
- Columnas: fecha, almacén, tipo, cantidad con signo,
  saldo, celda. Sin usuario.
- Filtros: intervalo de fecha, almacén, tipo, celda.
- Guest ve el histórico (`inventory.view`).
- Index muestra saldo 0 si hubo movimientos.

**Entra (puesto de movimientos, archivado):**

- Index se mantiene. El alta vive en otra pantalla,
  estilo v1 `/admin/stocks`.
- CTA abre el puesto vacío. Fila del Index: solo el
  artículo. `/create` desaparece.
- Buscador único: nombre, `ref`, `manual_ref`; carga
  al elegir, sin Mostrar.
- Almacenes del artículo; formulario al elegir almacén.
- Traspaso: almacén elegido = origen.
- Tras Guardar: permanece; recuerda artículo, almacén,
  tipo y celda; otra cantidad.
- Últimos 5 movimientos de la company.

**Entra (layout del puesto, archivado):**

- Escritorio: izquierda búsqueda y últimos 5;
  derecha artículo, almacenes y formulario.
- Móvil: mismos bloques apilados.
- CTA por almacén: aspecto Acciones Tabulator,
  icono Warehouse, tooltip «Seleccionar
  almacén»; botones a la derecha; cabecera
  Acciones centrada; pinchar la fila también
  elige.
- Sin almacén: «Selecciona un almacén».
- Con almacén: título del form «Movimiento en
  {almacén}», como v1.
- Scroll interno de almacenes solo si no caben.
- Saldo ≤ 0 resaltado. Resultados del buscador
  cuelgan del campo.

**Entra (lotes maestro+kardex, archivado):**

- Maestro `Lot`; lote `1` de arranque oculto.
- Kardex con `lot_id`; `result` por lote.
- Puesto asigna por detrás; FIFO si no hay lote
  elegido. Sin UI de lote.

**Entra (propuesta, CRUD Lotes + selector):**

- Functionality `lots`; menú Lotes tras Inventario.
- Index por producto (`batch_management`) con
  sublíneas de lotes; alta manual de lote vacío.
- Ver = histórico del lote (`lots.viewAny`);
  borrar solo si el saldo es 0 en todos los
  almacenes (neto company 0 no basta);
  código inmutable, único case-insensitive.
- Puesto: con flag, entrada/`y` exigen lote;
  salida/traspaso lote opcional o FIFO.

**Entra (sublíneas anidadas en Lotes, archivado):**

- El despliegue de lotes de un producto queda
  dentro del mismo ServerTable del Index, no
  en un bloque debajo del paginador.
- Un solo producto abierto a la vez; el
  chevron de Acciones es el único disparador.
- Producto con flag y cero lotes: se despliega
  vacío, aviso dentro de la fila.
- Fondo de sublíneas `#E6F6F2`.
- `ServerTable` gana la opción opt-in
  `nestedRows` (Nested Tables de Tabulator).
  Este corte solo la usa en Lotes.
- Columnas, Ver/Eliminar, JSON y rutas de
  sublíneas no cambian.

**No entra (siguen fuera):**

- Listado de histórico de toda la empresa.
- Traspaso entre celdas del mismo almacén (oleada 11).
- Pantalla de `StockTotal`; reservas, nº de serie.
- Patrones de lote; caducidad; renombrar `1`.
- Observaciones, documento, empleado.
- Borrar zonas; apagar mapa; canvas.
- Código, teléfono, flags v1.
- Functionality propia del mapa.
- Migración de datos v1.

## Entidades

| Entidad | Tabla | Dominio | Notas |
|---|---|---|---|
| `Store` | `stores` | Inventory | `BelongsToCompany`; `has_map` default false |
| `StoreType` | enum PHP | Inventory | `regular` / `incident` / `internal_consumption` |
| `StoreZone` | `store_zones` | Inventory | Zona; código único por almacén; plantilla JSON |
| `StoreBin` | `store_bins` | Inventory | UI Celda; `code` = ruta completa; único por almacén; `status` Active/Inactive |
| `Stock` | `stocks` | Inventory | Kardex; sin soft delete; `lot_id` obligatorio; saldo `result` por producto+almacén+lote; `operation` `s`/`r` |
| `StockTotal` | `stock_totals` | Inventory | Consolidado producto × almacén; `total` = suma de lotes; unique; sin soft delete; sin pantalla |
| `Lot` | `lots` | Inventory | Maestro; unique company+producto+code (CI, `LOWER(code)`); lotes nombrados pueden nacer vacíos; código `1` reservado; CRUD Functionality `lots` |
| `StockMovement` | `stock_movements` | Admin | Tipo global; Functionality `stock-movements` |

`Town` / geografía se **leen** desde Admin. No usar `Location`
(`WorksiteLocation` es dirección de obra).

## Dependencias

- **Admin** (Inventory → Admin = D): Company sesión, Town, Unit,
  `StockMovement` (lectura).
- **Catalog** (Inventory → Catalog = D): Product
  (`stock_management`, `batch_management`, unidad base).

## Librerías

Ninguna fuera del canon (`docs/standards/libraries.md`).

## Permisos y roles

| Functionality slug | Permisos Spatie | Roles seed (matriz) |
|---|---|---|
| `stores` | `stores.{view,viewAny,create,update,delete}` + comodín `stocks.access` | manager: CRUD; guest: view |
| `inventory` | `inventory.{view,viewAny,create,update,delete}` + comodín `stocks.access` | manager: sync 5; guest: view (Index + histórico; sin detalle de celdas) |
| `lots` | `lots.{view,viewAny,create,update,delete}` + comodín `stocks.access` | manager: sync 5; guest seed vacío; matriz recomendada guest: view + viewAny (tests con permisos explícitos) |

Zonas y celdas: Policy delega en `stores.update` del almacén padre.
Kardex: HTTP de alta en Inventario (`inventory.create`).
Inventario: consulta + alta + histórico del producto.
Tipos de movimiento: Functionality Admin `stock-movements`
(ficha Admin). Module Optional `stocks`.

## Referencia v1

| v1 | v2 |
|---|---|
| `Store` / `stores` | `Store` / `stores` |
| Sin ubicaciones internas | Mapa opt-in; zonas; huecos; generador; ampliar |
| `stock_movements` por company; kardex `stocks` | Tipos globales; kardex `Stock` con hueco, lote, `operation` y `result` por lote |
| `batches` / `batch_id` a menudo NULL | `Lot` / `lot_id`; `result` por lote; v1 `initial_qty` no se porta |
| Alta en pantalla de stock; traspaso resta+suma; `stocks_total` | Puesto de movimientos en Inventario; traspaso origen+destino; `StockTotal` producto × almacén |
| Histórico por producto (`stocks/{product}/show`) | Histórico del producto desde Acciones de Inventario |
| Module `stocks`; Functionality stores | igual; tipos en Configuración `stock-movements`; Inventario consulta, alta e histórico |

No clonar Livewire/Blade/yajra.

## Migración de datos v1→v2

**No aplica.**

## Checklist de vinculaciones (§6) — sublíneas anidadas Lotes

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-01 | No | Este corte no mueve stock ni reservas |
| V-02 | No | Sin asientos |
| V-03 | No | Sin efectos |
| V-04 | No | Sin numeración |
| V-05 | No | Sin PDF/Excel propio |
| V-06 | No | Sin notificaciones |
| V-07 | No | Sin permisos nuevos; siguen `lots.*` |
| V-08 | No | Sin ítem de menú nuevo |
| V-09 | No | Module `stocks` ya existe |
| V-10 | No | Sin precios |
| V-11 | No | Sin obras |
| V-12 | No | Sin translatable de entidad |
| V-13 | No | Sin fiscalidad |
| V-14 | No | Sin portal |
| V-15 | No | Sin migración v1 |
| V-16 | No | Sin cron |
| V-17 | No | Sin colas |
| V-18 | No | Sin onboarding |
| V-19 | No | Sin API externa |
| V-20 | No | Sin activity nueva |
| V-21 | Sí | Rutas `/admin/stocks/lots*` siguen bajo `module:stocks`; sin URI nueva |
| R-TEN-05 | Sí | Sublíneas e Index siguen scoped a la company de sesión |
| E2E | N/A | No toca flujos de `e2e.md` §4 |

## Checklist de vinculaciones (§6) — CRUD Lotes + selector

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-01 | Sí | Entrada sobre lote elegido/creado mueve kardex y `StockTotal` |
| V-02 | No | Sin asientos |
| V-03 | No | Sin efectos |
| V-04 | No | Patrones de lote = change posterior; alta manual |
| V-05 | No | Sin PDF/Excel propio |
| V-06 | No | Sin notificaciones |
| V-07 | Sí | Functionality `lots` + 5 permisos |
| V-08 | Sí | Menú Stocks → Lotes tras Inventario |
| V-09 | No | Module `stocks` ya existe |
| V-10 | No | Sin precios |
| V-11 | No | Sin obras |
| V-12 | No | Sin translatable de entidad |
| V-13 | No | Sin fiscalidad |
| V-14 | No | Sin portal |
| V-15 | No | Sin migración v1 |
| V-16 | No | Sin cron |
| V-17 | No | Sin colas |
| V-18 | No | Sin onboarding |
| V-19 | No | Sin API externa |
| V-20 | Sí | `Lot` ya es Auditable; sin pantalla activity nueva |
| V-21 | Sí | Rutas `/admin/stocks/lots*` bajo `module:stocks` |
| R-TEN-05 | Sí | Lotes e histórico de la company de sesión |
| E2E | N/A | No toca flujos de `e2e.md` §4 |

## Checklist de vinculaciones (§6) — lotes maestro+kardex

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-01 | Sí | El apunte crea lote si falta y mueve saldo por lote |
| V-02 | No | Sin asientos |
| V-03 | No | Sin efectos |
| V-04 | No | Patrones de lote = change posterior |
| V-05 | No | Sin PDF/Excel propio |
| V-06 | No | Sin notificaciones |
| V-07 | No | Sin permisos nuevos; sigue `inventory.*` |
| V-08 | No | Sin ítem de menú nuevo |
| V-09 | No | Module `stocks` ya existe |
| V-10 | No | Sin precios |
| V-11 | No | Sin obras |
| V-12 | No | Sin translatable de entidad |
| V-13 | No | Sin fiscalidad |
| V-14 | No | Sin portal |
| V-15 | No | Sin migración v1 |
| V-16 | No | Sin cron |
| V-17 | No | Sin colas |
| V-18 | No | Sin onboarding |
| V-19 | No | Sin API externa |
| V-20 | No | `Lot` maestro; sin pantalla de activity en este corte |
| V-21 | Sí | Alta sigue `/admin/stocks/inventory*` bajo `module:stocks` |
| R-TEN-05 | Sí | Lote y líneas de la company de sesión |
| E2E | N/A | No toca flujos de `e2e.md` §4 |

## Checklist de vinculaciones (§6) — layout del puesto

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-01 | No | Este corte no cambia el apunte de kardex |
| V-02 | No | Sin asientos |
| V-03 | No | Sin efectos |
| V-04 | No | Sin numeración |
| V-05 | No | Sin PDF/Excel propio |
| V-06 | No | Sin notificaciones |
| V-07 | Sí | El puesto sigue exigiendo `inventory.create` |
| V-08 | No | Sin ítem de menú nuevo |
| V-09 | No | Module `stocks` ya existe |
| V-10 | No | Sin precios |
| V-11 | No | Sin obras |
| V-12 | No | Sin translatable de entidad |
| V-13 | No | Sin fiscalidad |
| V-14 | No | Sin portal |
| V-15 | No | Sin migración v1 |
| V-16 | No | Sin cron |
| V-17 | No | Sin colas |
| V-18 | No | Sin onboarding |
| V-19 | No | Sin API externa |
| V-20 | No | Sin activity nueva |
| V-21 | Sí | Rutas del puesto siguen bajo `module:stocks` |
| R-TEN-05 | Sí | Últimos 5 y almacenes de la company; sin lecturas nuevas |
| E2E | N/A | No toca flujos de `e2e.md` §4 |

## Checklist de vinculaciones (§6) — puesto de movimientos

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-01 | Sí | El puesto apunta kardex; RecordStock/TransferStock |
| V-02 | No | Sin asientos |
| V-03 | No | Sin efectos |
| V-04 | No | Sin numeración |
| V-05 | No | Sin PDF/Excel propio |
| V-06 | No | Sin notificaciones |
| V-07 | Sí | Puesto con `inventory.create` (ya provisionado) |
| V-08 | No | Sin ítem de menú nuevo |
| V-09 | No | Module `stocks` ya existe |
| V-10 | No | Sin precios |
| V-11 | No | Sin obras |
| V-12 | No | Sin translatable de entidad |
| V-13 | No | Sin fiscalidad |
| V-14 | No | Sin portal |
| V-15 | No | Sin migración v1 |
| V-16 | No | Sin cron |
| V-17 | No | Sin colas |
| V-18 | No | Sin onboarding |
| V-19 | No | Sin API externa |
| V-20 | No | Línea de kardex ya inmutable; sin activity nueva |
| V-21 | Sí | Rutas del puesto `/admin/stocks/inventory*` bajo `module:stocks` |
| R-TEN-05 | Sí | Artículo, almacenes y últimos 5 de la company |
| E2E | N/A | No toca flujos de `e2e.md` §4 |

## Decisiones de producto

1. `Store` / Inventory / `stocks` / `stores`.
2. Mapa opt-in; `StoreZone` / `StoreBin`.
3. Zonas dentro del Edit del almacén (tabs); sin Functionality propia.
4. Código de zona editable; cascada a huecos vivos y eliminados.
5. Sin borrar zonas en este corte.
6. Listado nested = ServerTable.
7. Huecos desde la fila de zona; alta por tramos; Active/Inactive;
   sin borrar ni editar código.
8. Generador por rangos en la página de huecos; choque aborta
   la tanda; preview antes de persistir.
9. Ampliar: segundo CTA; salta existentes; cero nuevos = error.
10. Kardex nace con almacén+celdas; saldo guardado por almacén;
    tipos globales; UI de stock en 7/8.
11. Inventario: Functionality `inventory`; Index producto+almacén;
    UI Celda; candado si hay stock.
12. Alta en Inventario; traspaso entre almacenes; `StockTotal`
    al apuntar.
13. Histórico del producto desde Acciones; Index muestra
    saldo 0 si hubo movimientos; guest ve el histórico.
14. Puesto de movimientos estilo v1; Index se mantiene;
    fila solo artículo; recordar contexto tras Guardar.
15. Layout del puesto como v1; CTA de almacén; scroll
    interno solo si hace falta.
16. CTA con aspecto Tabulator e icono Warehouse;
    título del form «Movimiento en {almacén}».
17. Lote `Lot`; código de arranque `1` oculto si
    no hay gestión visible; `result` por lote;
    puesto asigna por detrás (último creado / FIFO).
18. Functionality `lots`; CRUD visible; lotes
    vacíos (saldo 0 en todos los almacenes);
    código único case-insensitive; selector
    en el puesto si hay flag.
19. Sublíneas de Lotes dentro del ServerTable
    (Nested Tables); acordeón de un producto;
    fondo `#E6F6F2`; opción `nestedRows`
    reutilizable, usada solo en Lotes en
    este corte.
