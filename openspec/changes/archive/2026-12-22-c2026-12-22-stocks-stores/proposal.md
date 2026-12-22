# Proposal

## Why

El catálogo v2 ya cubre productos; falta el maestro de almacenes para
arrancar Inventory. v1 tenía `Store` bajo el Module `stocks`. Este corte
expone el Module Optional `stocks` y el CRUD de almacenes por company,
sin stock ni ubicaciones internas.

## What Changes

- Reabrir el dominio PHP `App\Domains\Inventory` y registrar el Module
  SaaS Optional slug **`stocks`** con Functionality **`stores`**.
- Entidad **`Store`** / tabla `stores`: `company_id`, nombre, slug,
  tipo obligatorio, `featured`, dirección y cubicaje opcionales, status,
  Auditable, soft delete.
- Tipología: regular / incidencias / consumo interno. Editable en Edit
  salvo si el almacén está `featured`.
- `featured` manual: como máximo uno por (company + tipología); puede
  haber cero; sin auto-promoción al desmarcar, desactivar o borrar.
- CRUD Inertia Index/Create/Edit bajo `/admin/stocks/stores*` (R-URL-01).
- Ficha `docs/modules/Inventory.md`; glosario StoreType/featured;
  module-map y capabilities-map.
- Sin stock, ubicaciones, código/teléfono/flags v1 ni migración v1.

## Capabilities

### New Capabilities

- `stocks-module`: Module Optional `stocks`, Functionality `stores`,
  menú, tres capas, permisos y acceso tenant (V-21).
- `inventory-stores`: maestro `Store` por Company, tipología, featured
  por tipología, dirección/cubicaje y CRUD ServerTable.

### Modified Capabilities

_(ninguna)_

## Impact

- Código nuevo bajo `app/Domains/Inventory`, rutas
  `routes/domains/inventory.php`, páginas Inertia Inventory.
- `bootstrap/app.php` carga el domain file con `prefix('admin')`.
- Lectura Admin: Town/Province/Country (cascada geo); sin escritura.
- Seed Module/Functionality/`stocks.access`. Optional: no auto-autorizar.
- Docs: ficha Inventory, glossary, module-map, capabilities-map.
- Tests Pest: R-TEN-05, V-21, featured, tipo, usable. E2E: N/A.

## Excepciones a standards

- **Module slug `stocks`**: el kernel pide slug de Module en inglés.
  Decisión de producto (Luis, 2026-12-22), misma tensión que `rrhh`:
  continuidad v1 y label UI «Stocks». Functionality slug sí es inglés:
  `stores`.
