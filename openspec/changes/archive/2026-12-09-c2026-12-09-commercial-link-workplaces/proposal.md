# Proposal

## Why

Las Companies tuteladas (y, en lectura, las contrapartes con cuenta
propia) necesitan sedes visibles desde la ficha comercial Cliente /
Proveedor. Hoy el CRUD de workplaces solo opera sobre la company de
sesión (matriz); hace falta un tab nested que liste sedes de la
**contraparte** y permita gestionarlas solo a la tutora o a la propia
empresa.

## What Changes

- Tab **Centros de trabajo** siempre visible en Edit Cliente y Proveedor.
- ServerTable de `Workplace` con `company_id` = Company contraparte.
- Lectura: permiso circuito (`customers`/`providers`) **y**
  `workplaces.view`.
- Mutación (modal create/edit, toggle, delete): solo tutora si tutelada,
  o sesión = contraparte si cuenta propia; más `workplaces.create|update|delete`.
- Mismo formulario MVP que Create workplaces (sin Delegaciones).
- Declarar excepción R-TEN-10 / perímetro tutor sobre sedes ajenas a
  CurrentCompany.
- Docs Admin.md; tests. Worksites en ficha CP = otro change.

## Capabilities

### New Capabilities

- `commercial-link-workplaces`: tab sedes en ficha CP, authz tutora /
  propia, modal CRUD nested.

### Modified Capabilities

- `workplaces`: aclarar que pueden existir sedes con `company_id` =
  Company tutelada (≠ Delegación); el Index `/workplaces` de sesión
  sigue siendo el CRUD de la company en sesión; el aislamiento “otra
  company” admite la excepción del tab comercial.
- `customer-pricing-defaults`: Edit cliente incluye tab sedes.
- `providers`: Edit proveedor incluye tab sedes.
- `company-tutelage`: tutora puede gestionar workplaces de la tutelada
  vía ficha CP.

## Impact

- Rutas nested `/admin/companies/customers|{providers}/{cp}/workplaces*`.
- Actions reutilizan Create/Update/Delete Workplace con `company_id`
  explícito (contraparte), no solo CurrentCompany.
- UI: tab + modal reutilizando `WorkplaceForm` / campos equivalentes.
- E2E: N/A.
