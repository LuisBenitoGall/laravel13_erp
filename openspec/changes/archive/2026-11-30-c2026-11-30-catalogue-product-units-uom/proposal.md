# Proposal

## Why

El tab Unidades ya permite adoptar Units y marcar preferida, pero falta
el maestro UoM de visión (§2.6): unidad base y coeficientes a base,
necesario antes de MOQ/líneas/tienda sin ambigüedad de conversión.

## What Changes

- Ampliar pivote `product_unit`: `is_base` + `factor_to_base`.
- Sync: con adoptadas → exactamente 1 base, 1 preferida (`is_default`);
  alternativas con factor > 0 a la base; base = factor 1.
- UI tab Unidades: columna maestro (adoptadas, base, coef, preferida);
  columna cantidades vacía/placeholder (MOQ = change 3b).
- Specs `catalogue-product-units` + docs Catalog; Pest.

## Capabilities

### New Capabilities

_(ninguna)_

### Modified Capabilities

- `catalogue-product-units`: base + coeficientes; tab columna maestro.

## Impact

- Migración pivote; `SyncProductUnits` / Request / InertiaData /
  `ProductUnitsPanel`.
- Sin Inventory/Portal aún. E2E §4: **N/A**.
- Change posterior: MOQ + incremento (3b).
