# Proposal

## Why

El maestro `ProfitMargin` existe, pero el cliente comercial sigue con
`margin_rate` suelto y sin pool N+default. Falta la UI de modalidad
(Ninguno / Tarifa / Margen) en General y el tab Márgenes solo en
Edit cliente, alineado al patrón ya hecho con tarifas.

## What Changes

- Entidad `CustomerProviderProfitMargin` / tabla
  `customer_provider_profit_margins`: N márgenes por CP +
  `is_default`; Auditable + soft delete; sin copiar `margin_rate`.
- Drop `margin_rate` libre en `customer_providers`.
- Radio en General (Edit cliente): `none` | `discount` | `margin`
  con ayuda; tabs Tarifas/Márgenes visibles según modo (`none` =
  PVP, sin esos tabs).
- Tab Márgenes: pool con Star/Trash2 + ConfirmDialog.
- Resolve modo `margin` desde margen default del pool.
- Solo Edit cliente; N/A proveedores; CC×margen = futuro.

## Capabilities

### New Capabilities

- `commercial-link-customer-profit-margins`: pool N+default de
  ProfitMargin por CustomerProvider; UI tab Márgenes; sync mode.

### Modified Capabilities

- `customer-pricing-defaults`: sin `margin_rate` libre; resolve
  margin desde pool; radio General + tabs condicionados; docs.

## Impact

- Admin: model, migration, Actions, nested routes customers,
  General radio, Edit tabs, resolve + tests.
- Catalog: lectura ProfitMargin Active.
- Docs Admin/Catalog/glossary.
- E2E: N/A.
