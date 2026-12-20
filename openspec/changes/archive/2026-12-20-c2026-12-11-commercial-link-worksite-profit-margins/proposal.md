# Proposal

## Why

El pool de márgenes en CustomerProvider y el radio de modalidad ya
existen; falta el espejo en centros de coste (CC×provider) y la
cascada en modo `margin`. Sin ello no se puede especializar margen
por obra ni alinear el botón Acciones del tab CC con la modalidad
del cliente.

## What Changes

- Entidad `WorksiteProviderProfitMargin` / tabla
  `worksite_provider_profit_margins`: N márgenes por
  `(worksite_id, provider_id)` + `is_default`; Auditable + soft
  delete; sin copiar `margin_rate`.
- Cascada en `ResolveEffectiveCustomerPricing` modo `margin`:
  default CC×provider → default CP → PVP (`source` `worksite` |
  `customer` | `pvp`).
- UI Acciones tab CC del Edit cliente: un botón según
  `pricing_mode` — oculto si `none`; modal tarifas si `discount`;
  modal márgenes si `margin` (mismo patrón que tarifas CC).
- Rutas nested bajo worksites para el pool de márgenes (R-URL-01);
  **sin** pestaña márgenes en Edit maestro Worksite.
- Docs: Catalog/Admin/glossary; CC×margen deja de ser backlog.

## Capabilities

### New Capabilities

- `commercial-link-worksite-profit-margins`: pool N+default de
  ProfitMargin por Worksite y provider; modal márgenes desde
  Acciones CC; botón Acciones según modalidad del CP.

### Modified Capabilities

- `customer-pricing-defaults`: cascada margen CC→CP→PVP; roadmap
  CC×margen hecho.
- `commercial-link-worksite-tariffs`: modal/acción Tarifas solo
  cuando `pricing_mode` = `discount` (no siempre visible).
- `worksite-pricing-defaults`: documentar también pool márgenes
  CC×provider (sin rates en fila `worksites`).

## Impact

- Admin: model, migration, Actions, controller nested, modal React
  en commercial-link worksites, resolve margin + worksite.
- Catalog: lectura ProfitMargin Active del provider.
- Docs + tests R-TEN-05 / cascade margin.
- E2E: N/A.
