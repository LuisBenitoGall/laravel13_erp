# Proposal

## Why

El CRUD de almacenes ya existe; el catálogo aún no marca si un
artículo acepta gestión de stock ni, en ese caso, de lotes. Sin esos
flags el siguiente corte de Inventory no sabrá qué productos entran
en stock. Ahora solo se declara el sí/no en el producto.

## What Changes

- Columnas booleanas en `products`: `stock_management` y
  `batch_management`, default `false`.
- Solo producto físico. Servicios permanecen en `false`.
- Create no muestra los flags; el alta nace en `false`/`false`.
- Edit → tab General: `stock_management`; `batch_management` solo si
  stock está activo. Sin stock, lotes se persiste `false`.
- Guardado con `catalogue.update`. Sin Functionality Batch ni
  `batch.create`.
- Naming v2 de lotes: `batch_management` (v1: `batch`).
- Ficha Catalog, glosario y module-map.

## Capabilities

### New Capabilities

- `catalogue-product-stock-flags`: flags de aceptación de stock y
  lotes en Product; reglas physical/servicio y dependencia lotes↔stock.

### Modified Capabilities

- `catalogue-products`: Create sigue sin flags; Edit General los
  incluye para producto físico.

## Impact

- Catalog: migración `products`, modelo, factory, Create/Update
  Product, FormRequests, props Edit, `ProductForm` modo edit, i18n.
- Rutas existentes `/admin/products*` (R-URL-01). Sin menú nuevo.
- Sin Inventory kardex ni permisos nuevos.
- Tests Pest: alta default false, servicio, dependencia lotes,
  R-TEN-05 update. E2E: N/A.
