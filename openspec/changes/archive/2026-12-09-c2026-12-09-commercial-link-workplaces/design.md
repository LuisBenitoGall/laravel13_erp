# Design

## Context

Ver proposal.md — Why. `Workplace` usa `BelongsToCompany` + geo embebida.
Index sesión = CurrentCompany. Tuteladas son Companies sin cuenta SaaS;
no son Delegaciones (`parent_id`). Spec actual dice “sedes del grupo =
matriz” (opción A societaria) — no prohíbe sedes de una Company tutelada
distinta; este change las introduce explícitamente.

## Goals / Non-Goals

**Goals:**

- Tab sedes en ficha CP; listado por `company_id` contraparte; mutación
  tutora o propia; modal mismo form MVP.

**Non-Goals:**

- Worksite/CC en ficha CP; mapa Delegaciones; cambiar Index global de
  matriz; vista Create/Edit full-page nested.

## Decisions

### D1 — Dueño de la sede = contraparte

`Workplace.company_id` = `customer_id` (Mis clientes) o `provider_id`
(Mis proveedores). Misma Company en ambos circuitos ⇒ mismo set. No se
crean sedes “del tutor” disfrazadas: el tutor escribe en nombre de la
tutelada.

**Grupo societario (opción A):** intacto — Delegaciones siguen sin
`company_id` de sede propia; sedes del grupo = matriz vía
`/admin/companies/workplaces`.

### D2 — Authz

| Acción | Circuito | workplaces.* | Perímetro company |
|--------|----------|--------------|-------------------|
| table/index tab | `.view` customers o providers del CP | `workplaces.view` | CP en perímetro del circuito |
| store/update/status/destroy | `.update` del circuito (o create/delete si 10 alinea a acción) | `workplaces.create\|update\|delete` | (a) `counterpart.isTutored()` && `tutored_by` = sesión, o (b) sesión = counterpart |

Prop `can.manage_workplaces` al Edit para CTA/row actions.

Lectura de sedes de otra company vía CP = **R-TEN-10** declarado
(anclado al vínculo comercial + permisos).

### D3 — Bypass controlado de BelongsToCompany / CurrentCompany

Actions de mutación reciben `Company $owner` (contraparte) validada;
crean/actualizan con `company_id = $owner->id` usando
`withoutGlobalScope('company')` donde haga falta al cargar por id +
assert owner. Featured único **por** `$owner->id`.

Geo: reutilizar endpoints `workplaces/geo/*` (ya abiertos a quien tenga
permiso workplaces) o nested mirror — preferir los existentes si authz
lo permite con `workplaces.update`.

### D4 — UI modal

Tab `workplaces` / label i18n centros de trabajo. ServerTable columnas
como Index (name, town, featured, status + actions). Modal create/edit
reutiliza campos de `WorkplaceForm` (sin panel Delegaciones). Toggle
status + delete confirm en row actions. Tras OK: refresh table key.

### D5 — Vinculaciones / E2E

Sin Functionality nueva (V-07/V-08 no). V-20 Auditable Workplace sí.
E2E N/A. Actualizar Admin.md (Workplace + tutela + tab CP).

## Risks / Trade-offs

- [Scope BelongsToCompany] Tutor no ve sedes tutelada en Index global →
  Mitigation: intencional; solo tab CP (y futuro claim).
- [Cuenta propia + tercero] Solo RO en tab → Mitigation: D2; dueño usa
  `/workplaces` en su sesión.
- [Geo sin update] → Mitigation: exigir `workplaces.update` para cascada
  o abrir geo a view+manage flag.

## Migration Plan

Sin migración de esquema. Rutas + Actions + UI + tests + docs.

## Open Questions

Ninguna bloqueante. Authz exacta create vs update del circuito: usar
`customers.update` / `providers.update` para todas las mutaciones del
tab (como usuarios CP) **y** el permiso workplaces de la acción — cerrado
así por simplicidad.
