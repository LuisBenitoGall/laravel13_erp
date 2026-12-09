# Proposal

## Why

La ServerTable de direcciones de centros de coste muestra una sola
columna `address_label` que mezcla calle, CP, población, provincia y
país. Eso impide filtrar por cada dato. Hay que desglosarlo en cinco
columnas filtrables, en Edit sesión y en el drill-down de ficha CP
(mismo panel).

## What Changes

- UI: sustituir `address_label` por columnas Dirección, **CP**,
  Población, Provincia, País, cada una con header filter string.
- Mantener fecha de alta, principal, acciones y mass actions.
- Backend table (sesión + nested comercial): filterables/sortables
  sobre `address`, `cp`, `town_name`, `province_name`, `country_name`
  (joins/whereHas para geo).
- Actualizar tests que asertan `address_label` en table JSON.
- `address_label` deja de ser la presentación principal del listado;
  se puede retirar del Resource si no queda consumidor.

## Capabilities

### New Capabilities

<!-- Ninguna: cambio de presentación del listado existente. -->

### Modified Capabilities

- `worksite-locations`: columnas del ServerTable de direcciones
  (sesión y panel compartido con ficha CP).

## Impact

- `WorksiteLocationsPanel` columnas/filtros.
- `WorksiteLocationController` +
  `CommercialLinkWorksiteLocationController` table filters.
- TableRequests filterable; tests Feature de locations.
- E2E: N/A.
