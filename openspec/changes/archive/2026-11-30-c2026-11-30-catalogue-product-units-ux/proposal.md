# Proposal

## Why

El tab Unidades ya soporta adopción N:N, base, coef, preferida, MOQ e
incremento, pero el maestro UoM es confuso: el catálogo Active (~31)
vive al final en un scroll corto, detrás de base/preferida. Los
usuarios confunden el Select de «Unidad base» (solo adoptadas) con el
catálogo completo. Hay que invertir el orden cognitivo sin tocar el
contrato de backend.

## What Changes

- CTA prominente en el tab que abre un **modal** (búsqueda + checkboxes)
  para marcar/desmarcar Units posibles del producto.
- Modal = **draft** al form; el Guardar del tab sigue siendo el único
  `PUT …/units` (sin endpoint nuevo).
- Panel del maestro: solo unidades **adoptadas** + base + preferida +
  coeficientes (sin listado inline del catálogo completo).
- Empty state (0 adoptadas): base/preferida deshabilitadas; mensaje
  visible de fallback a `Unit.is_default` global.
- Al adoptar la primera unidad: auto base = preferida = esa.
- Al vaciar el conjunto: limpiar base/preferida en cliente y mostrar
  empty state.
- Specs / docs Catalog / Pest de presencia UI.

## Capabilities

### New Capabilities

_(ninguna — comportamiento UI del tab ya cubierto por
`catalogue-product-units`)_

### Modified Capabilities

- `catalogue-product-units`: layout del maestro (CTA+modal, lista solo
  adoptadas, empty state con fallback default global, auto-primera /
  vaciar).

## Impact

- Frontend: `ProductUnitsPanel.tsx` (+ posible modal hijo privado),
  i18n `lang/{es,en,ca}.json`.
- Docs: `docs/modules/Catalog.md`.
- Tests: Feature/source asserts de presencia CTA/modal/empty state
  (patrón actual de `ProductUnitsSyncTest` / sale quantities).
- **Sin** migraciones, Actions nuevas, ni cambios a
  `SyncProductUnits` / `ProductSaleUnit` (salvo copy/docs).
- E2E §4: N/A (no flujo e2e.md nuevo).

## Excepciones a standards

Ninguna.
