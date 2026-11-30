# Proposal

## Why

Los productos necesitan adoptar unidades del catálogo Admin global ya
existente. Falta el vínculo N:N con una preferida y un tab de ficha
ágil; sin eso no se puede avanzar a precios/líneas con unidad clara.

## What Changes

- Pivote Product↔Unit con `is_default` (≤1 preferida entre adoptadas).
- Tab «Unidades» en Edit Product (checks + Select default; patrón
  monedas empresa).
- Sync Action + Request; opciones Unit Active (+ ya vinculadas).
- Docs Catalog + module-map; Pest (sync, preferida, tenant, Inactive
  vinculada).

## Capabilities

### New Capabilities

- `catalogue-product-units`: asociación N:N + preferida y tab Unidades.

### Modified Capabilities

- `catalogue-products`: Edit incluye tab Unidades tras Documentos.

## Impact

- BE/FE Catalog; lectura `Unit` Admin (Catalog → Admin = D, ya en mapa).
- Sin CRUD Unit. E2E §4: **N/A**.
- Actualizar `Catalog.md` y `module-map.md` (unidades dejan de ser solo
  «pendiente»).
