# Proposal

## Why

Los huecos ya se crean a mano, pero un picking real exige
cientos de códigos. Sin generador por rangos el mapa no es
mantenible y el alta uno a uno solo sirve para excepciones.

## What Changes

- CTA Generar en la barra superior de la página de huecos
  de una zona. Functionality sigue `stores`.
- Un rango desde–hasta con ancho por cada segmento de la
  plantilla. El servidor expande y compone los códigos.
- Previsualizar recuento y muestra; persistir después.
- Si un código de la tanda ya existe en el almacén, no se
  crea ninguno. Huecos nuevos Active.
- Alta a mano de la oleada 3 intacta.
- Tope técnico de 2000 huecos por tanda (design D5).
- Ficha Inventory y capabilities-map. Sin Functionality
  nueva. Sin migración de esquema.

## Capabilities

### New Capabilities

- `inventory-store-bin-generator`: generación de huecos por
  rangos en la página de una zona; preview; aborto si hay
  choque; sin ampliar ni pisar.

### Modified Capabilities

- `inventory-store-map-contract`: deja de prohibir el
  generador; siguen prohibidos canvas, kardex y stock.
- `inventory-stores`: el NonGoal de generador deja de
  aplicar; el generador vive en
  `inventory-store-bin-generator`.

## Impact

- Inventory: Action de expandir/previsualizar/persistir,
  HTTP nested bajo bins, diálogo de rangos, CTA superior,
  i18n es/en/ca.
- Reutiliza `StoreMapTemplate`, unique withTrashed, Policy
  `StoreBin`, `CreateStoreBin` (alta a mano).
- Tests Feature: rangos, preview, choque, tope, R-TEN-05,
  V-21, 403. E2E: N/A.
- Sin `migrate:fresh`. Sin cambio de tablas.
