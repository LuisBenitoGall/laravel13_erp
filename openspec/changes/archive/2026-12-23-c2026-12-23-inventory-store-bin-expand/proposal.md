# Proposal

## Why

El generador solo crea tandas nuevas: si un código ya existe,
aborta todo. El almacén no puede crecer por el borde (p. ej.
añadir el pasillo D) sin dar de alta cada hueco a mano.

## What Changes

- CTA Ampliar en la barra superior de la página de huecos,
  distinto de Generar. Functionality sigue `stores`.
- Mismos rangos con ancho y tope 2000 que la oleada 4.
- Preview: nuevos vs ya existentes. Persistencia: saltar
  ocupados (Active, Inactive, eliminados) y crear solo los
  libres, Active.
- Cero huecos nuevos = error.
- Generar de la oleada 4 sigue abortando si hay choque.
- Ficha Inventory y capabilities-map. Sin Functionality
  nueva. Sin migración de esquema.

## Capabilities

### New Capabilities

- `inventory-store-bin-expand`: ampliar huecos de una zona
  saltando códigos ya usados; preview; error si no falta
  ninguno.

### Modified Capabilities

- `inventory-store-map-contract`: nombra Ampliar junto al
  generador; siguen prohibidos canvas, kardex y stock.
- `inventory-stores`: el NonGoal de ampliar mapa deja de
  aplicar; Ampliar vive en `inventory-store-bin-expand`.

## Impact

- Inventory: Action de ampliar, HTTP nested, CTA + diálogo,
  i18n es/en/ca.
- Reutiliza `StoreBinRangeExpander`, unique withTrashed,
  Policy `StoreBin`. Generar no cambia de contrato.
- Tests Feature: alargar pasillo, skip Inactive, cero
  nuevos, Generar sigue abortando, R-TEN-05, V-21, 403.
  E2E: N/A.
- Sin `migrate:fresh`. Archivar el change del generador
  antes de apply si sigue abierto.
