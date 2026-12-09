# Proposal

## Why

El Index de centros de trabajo y el tab CP de sedes muestran población y
CP, pero no dirección, provincia ni país como columnas filtrables.
Hay que alinearlas al criterio ya aplicado en direcciones de CC: cinco
columnas geo con filtro like/string cada una.

## What Changes

- UI Index `/admin/companies/workplaces` y
  `CommercialLinkWorkplacesPanel`: columnas Dirección, **CP**,
  Población, Provincia, País (filtro string cada una); label CP
  abreviado.
- Mantener nombre, principal y estado.
- Backend table sesión + nested comercial: filterables sobre
  `address`, `cp`, `town_name`, `province_name`, `country_name`
  (whereHas/joins geo). Resource ya expone los campos.
- Tests de filtro; E2E N/A.

## Capabilities

### New Capabilities

<!-- Ninguna: presentación de listados existentes. -->

### Modified Capabilities

- `workplaces`: columnas geo del Index ServerTable.
- `commercial-link-workplaces`: mismo desglose en el tab CP.

## Impact

- `Workplaces/Index.tsx`, `CommercialLinkWorkplacesPanel.tsx`.
- `WorkplaceTableRequest` + table filters en controllers sesión/
  comercial; `CommercialLinkWorkplaceTableRequest` filterable.
- Tests Feature workplaces / commercial-link workplaces.
