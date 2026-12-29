# Proposal

## Why

El kardex ya guarda cada movimiento, pero no hay pantalla
para consultarlo. Sin histórico, un saldo a 0 desaparece
del Index y no se puede ver cómo se llegó a esa cantidad.

## What Changes

- Histórico del producto dentro de Inventario, como v1:
  todas las líneas de ese producto en todos los almacenes.
- CTA específico en la columna Acciones del Index.
  Abrir la línea sigue mostrando el saldo por celdas.
- Columnas: fecha, almacén, tipo, cantidad con signo,
  saldo (`result` de la línea) y celda. Sin usuario.
- Filtros: intervalo de fecha, almacén, tipo y celda.
- Guest ve el histórico (`inventory.view`). El detalle
  de celdas sigue exigiendo `inventory.viewAny`.
- El Index lista saldo 0 si ese producto+almacén tuvo
  movimientos. Sin movimientos sigue sin aparecer.

## Capabilities

### New Capabilities

- `inventory-stock-history`: consulta del histórico de
  movimientos de un producto desde Inventario, con
  filtros y acceso guest.

### Modified Capabilities

- `inventory-stock-inventory`: el Index muestra saldo 0
  con movimientos; ofrece el CTA de histórico; el
  detalle de celdas no cambia.
- `inventory-stock-kardex`: el listado de movimientos
  vive en Inventario; sigue sin menú propio de kardex.
- `inventory-stock-entry`: tras un movimiento a saldo 0
  el producto sigue constando en el Index.
- `stocks-module`: las rutas de Inventario incluyen el
  histórico bajo `/admin/stocks/inventory*`.

## Impact

- Inventory: lecturas de `Stock`, Index (incluye 0),
  página e endpoint de histórico, i18n. Sin migración
  de esquema.
- E2E: N/A. Sin `migrate:fresh`.
