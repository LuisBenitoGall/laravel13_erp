# Design

## Context

Ver proposal.md — Why. `WorksiteLocation` ya existe bajo Edit sesión
`/admin/companies/worksites/{id}` (tab Direcciones). El tab CP de
Worksites (`commercial-link-worksites`) lista/mutate CC con authz
asimétrica; este change añade el hijo N sin cambiar el Edit sesión.

## Goals / Non-Goals

**Goals:**

- Drill-down en tab CC; nested locations bajo CP; authz create abierta
  en tutelada / lifecycle tutora; cuenta propia = dueño; reuso panel
  + dialog geo.

**Non-Goals:**

- Locations dentro del modal del CC; modal ancho con tabs; filas
  expandibles; cambiar Edit worksites sesión; pricing; tab sedes.

## Decisions

### D1 — UI drill-down (estado del panel)

El tab Centros de coste tiene dos estados cliente:

1. **Lista CC** — como hoy + row action «Direcciones».
2. **Locations del CC** — cabecera «← Centros de coste · {name}», CTA
   «Añadir dirección» si `can.create_*`, ServerTable + modal location.

Volver limpia el estado seleccionado (sin cambiar de tab Inertia).
Modal create/edit del CC permanece MVP sin locations.

### D2 — Authz (espejo opción 2 del CC)

| Acción | Circuito | worksites.* | Perímetro |
|--------|----------|-------------|-----------|
| table locations | `.view` | `worksites.view` | worksite de contraparte del CP |
| store | `.update` | `worksites.create` | (a) contraparte tutelada (cualquiera con perms), o (b) sesión = contraparte |
| update/status/destroy/bulk lifecycle | `.update` | `worksites.update`/`delete` | (a) sesión = tutor, o (b) sesión = contraparte |

Props: reutilizar o espejar `can.create_worksites` /
`can.manage_worksites` para CTAs de location (misma matriz de
perímetro; 20 puede exponer aliases
`can.create_worksite_locations` / `can.manage_worksite_locations` si
clarifica UI). Mass actions de lifecycle solo si manage.

Lectura/mutación create ajena = **R-TEN-10** anclada al vínculo CP.

### D3 — Nested + assert padre

Rutas:
`customers|{providers}/{cp}/worksites/{worksite}/locations*`
(table, store, update, status, destroy, bulk-status, bulk-delete).

Scoped: worksite.`company_id` = contraparte del CP; location pertenece
al worksite. Actions reutilizan las de sesión pasando owner/worksite
explícito + `withoutGlobalScope` donde haga falta. Featured único por
worksite intacto. Geo: `workplaces/geo/*` (ya usado por el dialog).

### D4 — Reuso UI

Parametrizar `WorksiteLocationsPanel` / `WorksiteLocationDialog` con
`baseUrl` (y flags canCreate/canManage) en lugar de hardcode sesión,
o wrappers comerciales finos que los envuelvan. Preferir un solo
componente parametrizado.

### D5 — Vinculaciones / E2E

Sin Functionality nueva. E2E N/A. Admin.md: drill-down + authz
locations en ficha CP.

### Excepciones a standards

- **R-TEN-10:** lectura y create (tutelada) de locations con
  `company_id` ≠ CurrentCompany vía ficha CP.

## Risks / Trade-offs

- [Estado cliente drill-down] Refresh Inertia puede resetear →
  Mitigation: estado en el panel; tras save location solo refresh
  table key.
- [Create abierto locations] Spam de direcciones → Mitigation:
  lifecycle solo tutora; soft delete; Spatie.
- [Mass actions en RO] → Mitigation: ocultar si !manage.

## Migration Plan

Sin migración de esquema. Rutas + authz + UI drill-down + tests +
docs.

## Open Questions

Ninguna bloqueante. Aliases de props can: preferencia de 20 alineada
a D2.
