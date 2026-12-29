# Proposal

## Why

El kardex ya guarda saldo por producto y almacén, pero no hay
pantalla para ver existencias. Sin consulta, el mapa y el
histórico no se pueden usar en el día a día.

## What Changes

- Functionality `inventory` en Stocks, menú Inventario tras
  Almacenes. URIs `/admin/stocks/inventory*`.
- Index ServerTable: fila producto + almacén; columnas
  producto, almacén, cantidad, unidad. Oculta saldo 0;
  muestra negativo.
- Detalle de fila: celdas de ese producto en ese almacén;
  sin mapa, solo el saldo del almacén.
- Edit de almacén: tab Existencias. Listado de celdas de
  zona: columna cantidad (suma de productos).
- No desactivar una celda con stock ≠ 0.
- UI: ES Celda, CA Cel·la, EN Bin. Tramo `slot` igual.
  Nombres internos `StoreBin` no cambian.
- Guest: solo Index (`inventory.view`). Manager: consulta
  Index y detalle (sync automático de los 5 permisos).

## Capabilities

### New Capabilities

- `inventory-stock-inventory`: consulta de existencias
  (Index, detalle, tab del almacén, cantidad por celda).

### Modified Capabilities

- `inventory-stock-kardex`: la consulta de saldo vive en
  `inventory-stock-inventory`; sigue sin alta ni histórico.
- `inventory-store-bins`: candado al desactivar con stock;
  columna cantidad; UI celda.
- `inventory-stores`: Edit gana tab Existencias; CRUD
  declara los tabs General, Zonas y Existencias.
- `inventory-store-zones`: Edit con tabs General, Zonas y
  Existencias.
- `inventory-store-map-contract`: la consulta de existencias
  vive en `inventory-stock-inventory`.
- `stocks-module`: Module `stocks` gana Functionality
  `inventory` tras `stores`.

## Impact

- Inventory: lecturas de `Stock`, policies, menú, i18n,
  tab Existencias, candado `UpdateStoreBinStatus`.
- Sin migración de esquema. Sin `StockTotal`. Sin alta.
- E2E: N/A. Sin `migrate:fresh`.
