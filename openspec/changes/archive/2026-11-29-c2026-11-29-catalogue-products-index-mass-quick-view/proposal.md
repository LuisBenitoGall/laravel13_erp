# Proposal

## Why

El Index de Products aún no tiene paridad operativa con Usuarios empresa:
falta seleccionar filas para Eliminar/Activar/Desactivar en masa, conmutar
status desde la fila y una vista rápida sin abrir el Edit completo.

## What Changes

- Mass actions ServerTable en Products: Eliminar (soft delete), Activar,
  Desactivar.
- Fila: toggle status + delete (confirm) + Edit existente.
- Vista rápida (Sheet): nombre, imagen featured o placeholder, familia,
  categorías, tags; CTA Editar si `catalogue.update`.
- Endpoints Catalog: status fila, bulk-status, bulk-delete, quick.
- Specs `catalogue-products` + entrada catálogo frontend si hay panel
  nuevo; Pest (bulk, status, quick, R-TEN-05).

## Capabilities

### New Capabilities

_(ninguna — comportamiento del Index Products)_

### Modified Capabilities

- `catalogue-products`: mass actions, status/delete de fila, vista rápida
  mínima extensible.

## Impact

- BE: `ProductController` + Actions/Requests; Policy por id; URL featured.
- FE: `Catalog/Products/Index`, `ProductQuickViewPanel` (o equivalente),
  formatter nombre.
- Sin deps nuevas. E2E §4: **N/A** (no flujo e2e.md de productos).
- No toca kit ServerTable salvo consumo opt-in; no amplía quick view a
  tabs futuros.
