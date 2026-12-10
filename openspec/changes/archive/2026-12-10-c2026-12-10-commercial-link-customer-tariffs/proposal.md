# Proposal

## Why

El maestro `Tariff` ya existe, pero el cliente comercial sigue con
`%` libres (`discount_rates`) y sin pool de tarifas reutilizable.
Hace falta vincular N tarifas (con una por defecto) solo en Edit
cliente, y eliminar los descuentos sueltos del CP.

## What Changes

- Entidad `CustomerProviderTariff` / tabla
  `customer_provider_tariffs`: N tarifas por CP + `is_default`;
  Auditable + soft delete; sin copiar `discount_rate`.
- UI y rutas nested solo bajo Edit cliente; ausente en Edit
  proveedor.
- Eliminar columna/uso de `discount_rates` libres en
  `customer_providers`; el % de descuento de ficha sale del maestro
  `tariffs` vía la asignación default.
- Ajuste **mínimo** de `ResolveEffectiveCustomerPricing` (y tests F1)
  para modo `discount`: leer `discount_rate` de la tarifa default
  del pool (sin rediseño F4/F5 ni CC).
- Docs: jerarquía futura CC→CP→PVP (contexto); asignación CP hecha.

## Capabilities

### New Capabilities

- `commercial-link-customer-tariffs`: pool N+default de Tariff por
  CustomerProvider; UI solo Edit cliente.

### Modified Capabilities

- `customer-pricing-defaults`: retirar lista libre `discount_rates`;
  modo `discount` alimentado por tarifas asignadas; resolver ficha
  desde tarifa default.

## Impact

- Admin: model/migration/Actions/Policy o authz customers,
  controllers nested, Pages Customers/Edit.
- Catalog: lectura de `Tariff` Active del tenant.
- Pricing support + tests CustomerProvider / resolve.
- Catalog.md / Admin.md / glossary si aplica.
- E2E: N/A (no flujo e2e.md §4).
- Márgenes, CC×tarifa, override pedido: fuera.
