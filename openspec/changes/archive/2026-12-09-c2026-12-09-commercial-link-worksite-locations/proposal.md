# Proposal

## Why

El tab Centros de coste en ficha Cliente/Proveedor ya lista y da de
alta Worksites de la contraparte, pero sin sus N direcciones. Hace
falta gestionar `WorksiteLocation` desde esa ficha sin meter el CRUD
en el modal del CC ni salir al Edit de sesión (inútil para tutelada).

## What Changes

- Drill-down en el tab Centros de coste: lista CC ↔ direcciones de un
  CC (cabecera volver + CTA Añadir dirección).
- Nested
  `/admin/companies/customers|{providers}/{cp}/worksites/{worksite}/locations*`.
- Reuso de panel/dialog de locations del Edit sesión (geo, principal,
  status, mass actions según can).
- Authz espejo opción 2 del CC: en tutelada create abierto (circuito +
  `worksites.create`); edit/toggle/delete/mass lifecycle solo tutora;
  cuenta propia = solo dueño.
- Excepción R-TEN-10 sobre locations ajenas a CurrentCompany vía CP.
- Docs Admin.md; tests. Sin tocar Edit worksites de sesión.

## Capabilities

### New Capabilities

- `commercial-link-worksite-locations`: drill-down de direcciones en
  tab CC de ficha CP; authz create abierta vs lifecycle tutora/dueño.

### Modified Capabilities

- `worksite-locations`: aislamiento y mutación admiten el circuito
  comercial declarado (además del Edit sesión).
- `commercial-link-worksites`: el tab CC incluye estado drill-down de
  direcciones (el modal del CC sigue sin locations).
- `company-tutelage`: tutora gobierna ciclo de vida de locations de
  CC tutelados; terceros autorizados pueden crear.

## Impact

- Controllers/Actions nested reutilizando Create/Update/Delete/Status/
  Bulk de WorksiteLocation con assert owner = contraparte.
- UI: estado dual en panel comercial; row action «Direcciones».
- Props `can.create_worksite_locations` /
  `can.manage_worksite_locations` (o reutilizar create/manage
  worksites si 10 alinea 1:1).
- E2E: N/A.
