# Proposal

## Why

Para poder referenciar tarifas desde el vínculo comercial hace falta
antes un maestro de tarifas por Company. Hoy no existe en v2; v1 tenía
`tariffs`. Se arranca el CRUD bajo Catálogo, sin asignación a clientes
ni centros de coste.

## What Changes

- Entidad `Tariff` / tabla `tariffs`: `company_id`, `name`, `slug`,
  `description` nullable, `discount_rate` (% descuento sobre PVP),
  `status`, Auditable, soft delete.
- CRUD Inertia Index/Create/Edit bajo `/admin/products/tariffs*`.
- Functionality `tariffs` + permisos + menú «Tarifas» en Catálogo
  (Module `products`).
- Glosario: Tarifa → `Tariff` / `tariffs` (deja de apuntar a `Rate`).
- Docs Catalog: maestro listo; asignación CP/CC = futuro.
- Sin pivotes de asignación ni productos excluidos.

## Capabilities

### New Capabilities

- `catalogue-tariffs`: maestro Tariff por Company, CRUD y menú
  Catálogo.

### Modified Capabilities

- `catalogue-module`: Functionality `tariffs` + ítem de menú Tarifas
  + permisos `tariffs.*`.

## Impact

- Dominio Catalog: model, migration, Actions, Policy, routes, Pages.
- Seed Functionality/menú Module `products`.
- glossary.md, Catalog.md, module-map si aplica.
- E2E: N/A (no flujo e2e.md §4).
