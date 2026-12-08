# Proposal

## Why

El slice F2 colgó `worksites` de `customer_providers` con overrides de
tarifa. Eso es incorrecto: un centro de coste pertenece a una
**Company** y puede usarse en muchas relaciones comerciales. Hay que
rehacer el maestro y su CRUD bajo Empresas antes de seguir el circuito
clientes/proveedores.

## What Changes

- Reemplazar esquema `worksites` por maestro:
  `company_id`, `name`, `slug`, `billing_center`, `status`, softDeletes.
  **Sin** `customer_provider_id` / `provider_id` / rates de pricing.
- CRUD Inertia (ServerTable + Create/Edit) bajo `/admin/companies/worksites*`
  (o path canónico bajo Empresas).
- Menú Empresas: ítem Obras/CC **justo después** de Centros de trabajo.
- Retirar CRUD nested `customers/{cp}/worksites` y UI de overrides.
- Ajustar pricing F2/F4 lo mínimo para no dejar suite/helpers rotos
  (ficha solo a nivel CP; sin override de obra) y documentar backlog
  “tarifa por CC” si se retoma.
- Actualizar Admin.md, glosario, specs `worksite-pricing-defaults` y
  deltas relacionados.

## Capabilities

### New Capabilities

- `worksites`: maestro obra/CC perteneciente a Company + CRUD + menú.

### Modified Capabilities

- `worksite-pricing-defaults`: invalidar modelo CP-hijo + rates en
  Worksite; remisión al maestro Company-owned.
- `customer-pricing-defaults`: dejar de resetear pricing en Worksites
  al cambiar modalidad (ya no hay rates en obra).
- `sale-price-resolution`: ficha efectiva solo a nivel CP; Worksite
  opcional sigue para lookup de pactado, sin rates F2.
- `agreed-product-prices`: integridad de `worksite_id` = obra de la
  misma company dueña (`provider_id` del CP), no “hijo del CP”.

## Impact

- Migración destructiva/alineación de `worksites`; factory, Policy,
  routes, Pages, MenuBuilder/href, RealignMenuCatalog orden.
- `ResolveEffectiveCustomerPricing`, `UpdateCustomerProvider` reset,
  tests Worksite/CustomerProvider/F4.
- **No** tutela, proveedores, b2b/b2c, pivote tarifa-CC.
- E2E §4: N/A.
- Workplace (centros de trabajo) intacto.

## Excepciones a standards

Ninguna.
