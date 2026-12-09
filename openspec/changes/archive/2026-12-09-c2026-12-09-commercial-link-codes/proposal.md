# Proposal

## Why

Los códigos con los que una empresa identifica a un cliente o a un
proveedor son propios de la **relación** comercial, no de la Company
global. Hoy `customer_providers` no los modela; hace falta el mismo motor
de patrones que productos (`NumberingPattern` / `NumberingService`), con
legado de importación (XOR) y dos CRUD de patrones bajo Empresas.

## What Changes

- Columnas bilaterales en `customer_providers`: `customer_code`,
  `provider_code`, FKs de patrón, `legacy_customer_code`,
  `legacy_provider_code`.
- XOR nuevo/legado por lado; resolución `code ?? legacy ?? company_id`
  del polo.
- Emisión del código nuevo en Edit tab **General** (no Create, no tab
  «Códigos»); RO tras emitir con reset explícito (`clear_own_code`).
- Solo el lado propio del circuito (cliente↔customer_*,
  proveedor↔provider_*); sin mitad ajena ni código manual suelto.
- `NumberingDocType`: `customer` y `provider`.
- Functionalities + CRUD: `customer-patterns` y `provider-patterns` bajo
  Empresas (menú y rutas `/admin/companies/...`).
- Docs: glosario, Admin.md, Realign/menu; tests de XOR, unicidad,
  emisión, reset y aislamiento de circuito.
- Nota futura (no implementar): sufijo de cuenta contable → `legacy_*`.

## Capabilities

### New Capabilities

- `commercial-link-codes`: códigos bilaterales en CP, XOR/legacy,
  resolución, edición solo lado propio en General, helper efectivo.
- `customer-pattern-catalog`: CRUD patrones `doc_type=customer`
  (Functionality `customer-patterns`).
- `provider-pattern-catalog`: CRUD patrones `doc_type=provider`
  (Functionality `provider-patterns`).

### Modified Capabilities

- `numbering-patterns`: admite `doc_type` customer y provider además de
  product.
- `customer-pricing-defaults`: Edit cliente — códigos en General.
- `providers`: Edit proveedor — códigos en General.
- `menu-core-pillars`: ítems Empresas para ambos CRUD de patrones.

## Impact

- Migración `customer_providers` + enum `NumberingDocType`.
- Policies/permisos `customer-patterns.*` / `provider-patterns.*`;
  RealignMenuCatalog + seed.
- UI: patrones (espejo de product-patterns) + sección códigos en Edit CP.
- E2E: N/A.
