# Proposal

## Why

El mapa ya nombra huecos, pero no hay histórico de cantidades.
Sin tipos de movimiento globales y sin kardex persistible, las
oleadas 7 y 8 no tendrían dónde leer ni apuntar stock.

## What Changes

- Catálogo global `StockMovement` en Configuración: CRUD,
  Functionality `stock-movements`, Module `settings`. Sin
  `company_id`. Signos `s`/`r`/`x`/`y`. Semilla `EM`/`SM`/`TA`/`DI`.
- Contrato persistible del kardex `Stock`: línea inmutable,
  `store_id` siempre, hueco según mapa, saldo de producto +
  almacén guardado, negativo permitido.
- Action de apuntar `s`/`r`/`y` (sin HTTP de kardex). Traspaso
  `x` no se persiste en este corte.
- Inventory lee Product (`stock_management`, unidad). Fichas
  Inventory y Admin, glosario, module-map.

## Capabilities

### New Capabilities

- `admin-stock-movements-catalog`: tipos de movimiento globales
  en Configuración; CRUD; semilla de cuatro básicos.
- `inventory-stock-kardex`: línea de kardex inmutable con
  almacén, hueco, saldo de almacén y unidad.

### Modified Capabilities

- `inventory-store-map-contract`: el kardex persistible vive
  en `inventory-stock-kardex`; este capability no expone
  pantallas de kardex ni canvas.
- `inventory-stores`: el CRUD de almacenes sigue sin UI de
  kardex; el contrato persistible vive en
  `inventory-stock-kardex`.
- `catalogue-product-stock-flags`: los flags siguen sin
  pantallas de kardex; el kardex vive en
  `inventory-stock-kardex`.
- `menu-core-pillars`: Configuración gana el ítem de tipos
  de movimiento.

## Impact

- Admin: migración `stock_movements`, CRUD `/admin/settings/stock-movements*`,
  seeder, menú SA.
- Inventory: migración `stocks`, Action de apuntar, tests de
  invariantes y R-TEN-05. Sin rutas de kardex.
- Catalog: lectura de Product y unidades. Sin UI nueva.
- E2E: N/A. Sin `migrate:fresh`.
