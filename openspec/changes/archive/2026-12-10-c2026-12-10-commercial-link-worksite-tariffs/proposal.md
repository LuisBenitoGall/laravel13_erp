# Proposal

## Why

El pool de tarifas en CustomerProvider ya existe; falta el de centros
de coste **por proveedor otorgante**, con cascada CC → CP → PVP.
Sin ello no se puede cumplir la jerarquía acordada ni el caso
«mismo CC, tarifas distintas según ACME/PROVEX».

## What Changes

- Entidad `WorksiteProviderTariff` / tabla
  `worksite_provider_tariffs`: N tarifas por
  `(worksite_id, provider_id)` + `is_default`; Auditable + soft
  delete; sin copiar `discount_rate`.
- UI de gestión del pool (provider = sesión) en Edit Worksite de
  sesión y reutilizable en el flujo comercial de CC del Edit
  cliente cuando el actor puede gestionar ese CC.
- Cascada mínima en `ResolveEffectiveCustomerPricing` (+ consumo
  desde `ResolveStartingSalePrice` pasando `Worksite` opcional):
  default CC×provider → default CP → PVP.
- Docs: roadmap pricing / Catalog / Admin; sin override pedido ni
  márgenes.

## Capabilities

### New Capabilities

- `commercial-link-worksite-tariffs`: pool N+default de Tariff por
  Worksite y provider otorgante; UI de gestión; cascada resolve.

### Modified Capabilities

- `customer-pricing-defaults`: ficha efectiva con Worksite opcional
  y fuente `worksite` en cascada.
- `worksite-pricing-defaults`: documentar asignación por pivote
  (no rates embebidos en `worksites`).

## Impact

- Admin: model, migration, Actions, nested routes bajo worksites,
  panel React, resolve + StartingSalePrice wiring.
- Catalog: lectura Tariff Active del provider.
- Docs + tests R-TEN-05 / cascade.
- E2E: N/A.
