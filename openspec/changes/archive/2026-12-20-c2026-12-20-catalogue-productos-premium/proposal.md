# Proposal

## Why

Hace falta un % propio por producto dentro de una tarifa o un margen
(Productos Premium, como v1), no un checkbox global de PVP. Sin ello
el motor solo aplica el % del maestro. El pactado sigue mandando.

## What Changes

- Tablas Catalog `tariff_product_exclusions` y
  `profit_margin_product_exclusions`: % propio por maestro×producto;
  unique del par; Auditable; sin versionar en `product_prices`.
- UI Edit tarifa y Edit margen: tabs General + Productos Premium
  (listado, alta, editar %, quitar). Sin replicar.
- Tab Precios del producto (si hay PVP vigente): secciones Tarifas y
  Márgenes con %; amarillo si ≠ maestro; Guardar propio.
- Motor: tras elegir tarifa/margen efectiva (cascada CC→CP), si hay
  Premium de ese producto en ese maestro, usar su %; si no, el del
  maestro. Pactado gana. Premium no fuerza PVP.
- Docs/glossary; sin reabrir pricing en Mis centros de coste.

## Capabilities

### New Capabilities

- `catalogue-premium-products`: persistencia y UI de Productos
  Premium por tarifa y por margen; lookup en el motor de partida.

### Modified Capabilities

- `catalogue-tariffs`: Edit con tabs; Premium de esa tarifa
  permitido (sigue sin asignar tarifa a CP/CC).
- `catalogue-profit-margins`: igual para márgenes.
- `catalogue-product-prices`: tab Precios muestra secciones
  Tarifas/Márgenes cuando hay PVP vigente.
- `sale-price-resolution`: % de ficha = Premium del maestro
  efectivo si existe; pactado sigue ganando.
- `customer-pricing-defaults`: el % de tarifa/margen default puede
  ser sustituido por Premium de ese maestro×producto.

## Impact

- Catalog: migrations, models, Actions, nested routes
  `/admin/products/tariffs|profit-margins/{id}/premium-products*`,
  PUT premium-rates en producto, React tabs + paneles.
- Admin: `ResolveEffectiveCustomerPricing` expone id del maestro
  efectivo; `ResolveStartingSalePrice` aplica % Premium.
- Tests R-TEN-05, motor, UI source. E2E: N/A.
- Docs Catalog.md / glossary. Sin Functionality nueva.
