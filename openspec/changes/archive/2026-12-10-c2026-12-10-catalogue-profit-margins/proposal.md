# Proposal

## Why

Tras el maestro Tarifas (descuento % sobre PVP) hace falta el espejo
de **márgenes de beneficio** como catálogo nombrado por Company.
Hoy solo existe el % suelto en ficha CP; no hay maestro reutilizable.
Luis limita este change al **maestro CRUD**, sin asignación ni
cambios de pricing.

## What Changes

- Entidad `ProfitMargin` / tabla `profit_margins`: `company_id`,
  `name`, `slug`, `description` nullable, `margin_rate` (%),
  `status`, Auditable, soft delete.
- CRUD Inertia Index/Create/Edit bajo
  `/admin/products/profit-margins*`.
- Functionality `profit-margins` + permisos + menú «Márgenes de
  beneficio» en Catálogo (tras Tarifas, antes de Artículos patrones).
- Glosario + `Catalog.md` / catalogue-module: entidad y menú.
- Sin pivotes a CP/CC, sin tocar F1–F4 ni rates embebidos en CP.

## Capabilities

### New Capabilities

- `catalogue-profit-margins`: maestro ProfitMargin por Company, CRUD
  y menú Catálogo (sin asignación).

### Modified Capabilities

- `catalogue-module`: Functionality `profit-margins` + ítem de menú
  Márgenes de beneficio + permisos `profit-margins.*`.

## Impact

- Dominio Catalog: model, migration, Actions, Policy, routes, Pages
  (espejo Tariff).
- Seed Functionality/menú Module `products`.
- glossary.md, Catalog.md, module-map si lista entidades Catalog.
- E2E: N/A (no flujo e2e.md §4).
- Ficha de módulo nueva: no (amplía Catalog existente).
