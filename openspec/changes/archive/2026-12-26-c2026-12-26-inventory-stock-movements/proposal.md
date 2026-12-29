# Proposal

## Why

El alta actual obliga a rellenar un formulario en
blanco por cada movimiento y vuelve al Index. Para
decenas de entradas seguidas eso es lento. Hace falta
un puesto al estilo de v1, sin perder el Index de
existencias.

## What Changes

- El Index de Inventario se mantiene como consulta.
- El CTA de alta abre una pantalla de movimientos
  distinta, vacía. `/admin/stocks/inventory/create`
  desaparece (**BREAKING** de esa URI).
- Un buscador carga el artículo al elegirlo (nombre,
  `ref` o `manual_ref`), sin botón Mostrar.
- Con el artículo se listan sus almacenes; al elegir
  almacén aparece el formulario.
- Desde una fila del Index se abre el puesto solo
  con el artículo, no con el almacén.
- Traspaso: el almacén elegido es el origen; se pide
  destino y celdas si hay mapa.
- Tras Guardar se permanece en el puesto y se
  recuerdan artículo, almacén, tipo y celda; la
  cantidad queda lista para otra.
- Últimos 5 movimientos de la company, como v1.
- Permiso `inventory.create`. URIs bajo
  `/admin/stocks/inventory*`.

## Capabilities

### New Capabilities

- `inventory-stock-movements`: puesto de alta de
  movimientos al estilo v1, separado del Index.

### Modified Capabilities

- `inventory-stock-entry`: el alta deja de ser la
  página Create; el CTA abre el puesto; tras Guardar
  no vuelve al Index.
- `inventory-stock-inventory`: el Index sigue; la
  fila abre el puesto con el artículo.
- `inventory-stock-kardex`: el alta HTTP vive en el
  puesto de movimientos.
- `stocks-module`: las rutas de Inventario incluyen
  el puesto y dejan de exponer `/create`.

## Impact

- Inventory: UI del puesto, búsqueda de artículo,
  saldos por almacén, últimos 5, redirect tras POST.
  Sin migración de esquema. RecordStock y
  TransferStock no cambian de reglas.
- Catalog: lectura de productos con
  `stock_management`.
- E2E: N/A. Sin `migrate:fresh`.
