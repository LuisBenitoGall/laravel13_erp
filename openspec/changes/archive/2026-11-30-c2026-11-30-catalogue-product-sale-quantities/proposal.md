# Proposal

## Why

El tab Unidades ya tiene maestro UoM (base/coef/preferida) pero la
columna de cantidades sigue en placeholder. Hace falta MOQ e incremento
por producto (visión §2.6) y una Unit global default cuando no hay
preferida, antes de pedidos/tienda.

## What Changes

- `products.moq` + `products.sale_increment` (decimal 2, default 1).
- `units.is_default` (bool; ≤1 true global); seed/marcar Unit “Unidad”
  (`slug=unidad`, símbolo Uds) como default.
- Resolver UoM venta: preferida producto → Unit `is_default`.
- Columna derecha del tab: campos MOQ/incremento; mismo submit sync.
- Specs catalogue-product-units + admin-units; docs; Pest.
- CRUD Admin del flag: change posterior.

## Capabilities

### New Capabilities

_(ninguna)_

### Modified Capabilities

- `catalogue-product-units`: cantidades en tab; campos Product; resolver
  UoM.
- `admin-units-catalog`: flag `is_default` ≤1 (sin UI CRUD aún).

## Impact

- Migraciones `products` + `units`; Sync/panel Product; helper resolución
  UoM; seeder/data Unit default.
- Sin validación en pedidos/Portal (opcional helper). E2E §4: **N/A**.
