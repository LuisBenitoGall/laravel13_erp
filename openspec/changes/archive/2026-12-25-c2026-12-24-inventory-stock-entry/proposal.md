# Proposal

## Why

Inventario ya consulta existencias, pero no hay forma de
apuntar un movimiento. Sin alta manual ni consolidado
`StockTotal`, el primer stock de un producto no puede
entrar y el traspaso entre almacenes sigue bloqueado.

## What Changes

- CTA de alta arriba en el Index de Inventario.
  Formulario por ahora en Inventario. Permiso
  `inventory.create`. URIs bajo `/admin/stocks/inventory`.
- Campos: producto, tipo, cantidad, almacén y, si hay
  mapa, celda. Sin observaciones. El producto puede
  elegirse aunque aún no figure en el Index.
- Tipos Active; el signo manda. `DI` como `EM`/`SM`.
  Traspaso `x`: origen y destino distintos; celda si
  hay mapa. Mismo almacén fuera (oleada 11).
- Cada línea guarda la operación efectiva `s` o `r`
  para que el saldo de celda sume bien el traspaso.
- `StockTotal` nace con grano producto + almacén;
  se escribe al apuntar; sin pantalla propia.
- El histórico de movimientos queda para la oleada
  siguiente.

## Capabilities

### New Capabilities

- `inventory-stock-entry`: alta manual desde Inventario,
  tipos Active, traspaso entre almacenes y consolidado
  `StockTotal` producto × almacén.

### Modified Capabilities

- `inventory-stock-kardex`: persiste `s`/`r`/`y` y
  traspaso `x`; cada línea guarda operación `s` o `r`;
  sigue sin listado de movimientos.
- `inventory-stock-inventory`: ofrece el alta; sigue
  sin histórico; el saldo de celda usa la operación
  de la línea.
- `stocks-module`: las rutas de Inventario incluyen
  el alta bajo `/admin/stocks/inventory*` y
  `inventory.create`.

## Impact

- Inventory: migración `operation` en `stocks`; tabla
  `stock_totals`; `RecordStock` + traspaso; HTTP de
  alta; `StockBalance` por operación; i18n.
- Catalog: lectura de productos con `stock_management`.
- Admin: lectura de tipos Active.
- E2E: N/A. Sin `migrate:fresh`.
