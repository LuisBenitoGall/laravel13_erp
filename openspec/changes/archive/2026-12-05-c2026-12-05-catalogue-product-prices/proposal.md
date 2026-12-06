# Proposal

## Why

Las modalidades de tarifa SaaS (listas, %, margen, overrides) necesitan
un tronco común: precios del artículo con histórico. Sin Capa 0 no hay
PVP/base/coste de partida ni auditoría de cambios. Catalog aún no
persiste precios; el backlog y la visión (§2.6) lo marcan como siguiente
pieza maestra.

## What Changes

- Entidad **ProductPrice** versionada por Product/Company: coste de
  referencia + precio de venta base; como máximo una versión vigente.
- Guardar cambios = cerrar vigente + crear nueva (histórico).
- Tab **Precios** en Edit Product (vigente + histórico); sync con
  `catalogue.update`.
- Specs nuevas `catalogue-product-prices` + tab en `catalogue-products`;
  docs Catalog; Pest (vigencia, tenant, decimales).
- **No** `pricing_mode`, listas A/B/C, resolución en pedidos ni costes
  automáticos de compras.

## Capabilities

### New Capabilities

- `catalogue-product-prices`: cimiento versionado coste ref. + venta
  base + histórico por Product.

### Modified Capabilities

- `catalogue-products`: tab Precios en Edit (tras Unidades).

## Impact

- Migración `product_prices`; modelo/Action/Request/Policy vía Product;
  ruta `PUT …/prices`; Inertia tab.
- Decimales standards: venta 3 / coste 4.
- E2E §4: N/A. R-TEN-05 obligatorio.
- Capas 1–2 = changes posteriores.

## Excepciones a standards

Ninguna.
