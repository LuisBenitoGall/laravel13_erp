# Proposal

## Why

El puesto ya tiene el layout de v1, pero el CTA de
almacén no parece un botón de Acciones Tabulator,
usa un icono que no representa la acción y el
formulario no dice en qué almacén se apunta.

## What Changes

- CTA de cada almacén: aspecto de los botones de
  Acciones Tabulator (`tabulator-actions-btn`).
- Botones de acción alineados a la derecha.
  Cabecera «Acciones» centrada (Luis; ServerTable).
- Icono del CTA: `Warehouse`, no `ArrowLeftRight`.
  Tooltip «Seleccionar almacén» se mantiene.
- Con almacén elegido, el formulario muestra
  «Movimiento en {almacén}», como v1.
- Layout de dos columnas, buscador, scroll, aviso,
  clic en fila, URIs, POST y reglas de stock no
  cambian en esta corrección.

## Capabilities

### New Capabilities

- Ninguna.

### Modified Capabilities

- `inventory-stock-movements`: aspecto y
  alineación del CTA, icono Warehouse y título
  del formulario como v1.

## Impact

- UI `Movements.tsx`, `InventoryMovementForm` e
  i18n es/en/ca. Sin migración ni cambio de
  POST/search/stores.
- E2E: N/A. Sin `migrate:fresh`.
