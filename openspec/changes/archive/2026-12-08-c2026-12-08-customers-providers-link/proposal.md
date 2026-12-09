# Proposal

## Why

El Create de cliente solo vincula una Company existente y pide pricing
en la misma pantalla. Hace falta el circuito real de alta/vínculo
(cliente y proveedor): elegir existente o crear empresa mínima
tutelada, menú Proveedores, y Edit con tabs — sin mezclar CC ni
engorde de ficha.

## What Changes

- Create cliente/proveedor en **dos columnas** (selector | alta
  name/tradename/NIF) con XOR; sin modalidad de precio.
- Checkbox vínculo inverso (2.ª fila CP); default off.
- `b2b`/`b2c` en `customer_providers` (circuito actual: b2b=true,
  b2c=false).
- `companies.tutored_by_company_id` + alta tutelada (sin cuenta SaaS /
  sin path CreateCompany de tenant pleno).
- Menú/Functionality **Proveedores** tras Clientes; Index
  `customer_id` = sesión.
- Redirect Create → Edit con **solo tab General**.
- Soft delete del vínculo si aún no está expuesto.

## Capabilities

### New Capabilities

- `company-tutelage`: tutela vía `tutored_by_company_id` y alta de
  Company tutelada desde el circuito comercial.
- `providers`: menú, Index/Create/Edit del lado proveedor (simétrico).

### Modified Capabilities

- `customer-pricing-defaults`: Create sin pricing UI; alta/vínculo
  XOR; checkbox inverso; `b2b`/`b2c`; Edit shell tab General;
  aclarar listados clientes vs proveedores respecto al ancla
  `provider_id`.

## Impact

- Migraciones `companies`, `customer_providers`; Actions Create
  tutelada + link; RealignMenuCatalog; Policies/permisos
  `providers.*` (o reuso que fije design); Pages Create/Edit/Index.
- E2E §4: N/A (portal cliente aún no).
- **No** CC, claim verificado, notificaciones, pricing UI Edit, b2c
  ecommerce.

## Excepciones a standards

Ninguna (tutela ≠ `parent_id` / Delegación).
