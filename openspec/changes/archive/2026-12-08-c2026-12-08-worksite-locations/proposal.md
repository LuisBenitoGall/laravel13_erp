# Proposal

## Why

El Edit de centro de coste ya tiene tab Direcciones en stub. Hace falta
el CRUD real de N direcciones por Worksite (`worksite_locations`) para
cerrar ese hueco sin engordar el maestro con una sola dirección
embebida.

## What Changes

- Nueva entidad `WorksiteLocation` / tabla `worksite_locations`
  (`worksite_id`, `company_id` denormalizado, `address`, `cp`,
  `town_id`, `featured`, `status`, audit, softDeletes).
- Listado ServerTable en tab Direcciones del Edit Worksite: dirección
  completa, fecha alta, principal, acciones + mass
  activar/desactivar/eliminar.
- Modal único create/edit (cascada geo); CTA «Añadir dirección» y
  «Eliminar» (CC) en la barra del Edit.
- `featured` ≤1 por Worksite (dirección por defecto; consumo futuro).
- Docs: glosario + fila Worksite/Location en Admin.md; module-map.

## Capabilities

### New Capabilities

- `worksite-locations`: direcciones N de un centro de coste + CRUD
  nested en Edit Worksite (tab, modal, mass, tenancy).

### Modified Capabilities

- `worksites`: superficie Edit — tab Direcciones deja de ser stub;
  CTAs de barra (añadir dirección + eliminar CC).

## Impact

- Migración, model, factory, Actions, Policy vía `worksites.*`,
  routes nested, Resource, panel React + Dialog, bulk endpoints.
- Reutilizar geo Workplace o endpoints compartidos.
- Tests R-TEN-05, featured único, mass, destroy CC desde Edit.
- E2E §4: N/A.
- **No** Address polimórfica, Workplace, pricing, menú nuevo.

## Excepciones a standards

Ninguna.
