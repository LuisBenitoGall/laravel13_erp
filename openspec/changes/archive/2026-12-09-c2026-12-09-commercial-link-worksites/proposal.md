# Proposal

## Why

Desde la ficha comercial Cliente / Proveedor hace falta ver y dar de alta
centros de coste (`Worksite`) de la Company contraparte. A diferencia de
sedes, en tutelada el alta puede hacerla cualquier actor autorizado del
circuito (siempre Active); editar, activar/desactivar y eliminar quedan
reservados a la tutora.

## What Changes

- Tab **Centros de coste** siempre visible en Edit Cliente y Proveedor.
- ServerTable de `Worksite` con `company_id` = Company contraparte.
- Lectura: permiso circuito (`customers`/`providers`) **y**
  `worksites.view`.
- **Tutelada:** create abierto (circuito + `worksites.create`), status
  siempre Active; update/status/delete solo tutora + permisos
  `worksites` de la acción.
- **Cuenta propia:** mutaciones solo si sesión = contraparte (espejo
  sedes).
- Modal create/edit alineado a `WorksiteForm` MVP (`name`,
  `billing_center`; status forzado Active en create del tab).
- Excepción R-TEN-10 / perímetro sobre CC ajenos a CurrentCompany vía
  ficha CP.
- Docs Admin.md; tests. Sin cambiar Index global de worksites ni
  pricing.

## Capabilities

### New Capabilities

- `commercial-link-worksites`: tab CC en ficha CP; authz create abierta
  en tutelada vs ciclo de vida solo tutora; cuenta propia = dueño.

### Modified Capabilities

- `worksites`: permitir nested bajo ficha CP (retirar/reemplazar
  «Sin CRUD nested bajo clientes»); Index sesión sigue acotado a
  CurrentCompany; aislamiento admite excepción del tab comercial.
- `customer-pricing-defaults`: Edit cliente incluye tab Centros de
  coste.
- `providers`: Edit proveedor incluye tab Centros de coste.
- `company-tutelage`: tutora gobierna ciclo de vida de Worksites de la
  tutelada; terceros autorizados pueden crear (Active).

## Impact

- Rutas nested `/admin/companies/customers|{providers}/{cp}/worksites*`.
- Actions Create/Update/Delete/Status Worksite con `company_id`
  explícito (contraparte); create fuerza Active.
- UI: tab + modal; props `can` separadas create vs manage lifecycle.
- E2E: N/A.
