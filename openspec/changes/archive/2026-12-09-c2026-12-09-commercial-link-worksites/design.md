# Design

## Context

Ver proposal.md — Why. `Worksite` usa `BelongsToCompany` (`name`,
`slug`, `billing_center`, `status`, soft delete). Index sesión =
CurrentCompany. El spec vigente prohibía nested bajo clientes (anti
pricing-por-obra F2); este change lo reabre **solo** para el tab
comercial sin rates. Paralelismo UI con `commercial-link-workplaces`,
authz **asimétrica** en create vs ciclo de vida.

## Goals / Non-Goals

**Goals:**

- Tab CC en ficha CP; listado por `company_id` contraparte; create
  abierto en tutelada (Active); update/status/delete solo tutora;
  cuenta propia = sesión contraparte; modal MVP.

**Non-Goals:**

- Worksite locations desde el tab CP; pricing/rates; cambiar Index
  global; full-page Create/Edit nested; alterar tab sedes.

## Decisions

### D1 — Dueño del CC = contraparte

`Worksite.company_id` = `customer_id` (Mis clientes) o `provider_id`
(Mis proveedores). Misma Company en ambos circuitos ⇒ mismo set. El
tutor (y terceros en create) escriben en nombre de la tutelada, no
como `company_id` = CurrentCompany.

### D2 — Authz asimétrica

| Acción | Circuito | worksites.* | Perímetro company |
|--------|----------|-------------|-------------------|
| table | `.view` customers/providers | `worksites.view` | CP en perímetro circuito |
| store | `.update` circuito | `worksites.create` | (a) contraparte `isTutored()` (cualquier sesión con perms), o (b) sesión = contraparte |
| update/status/destroy | `.update` circuito | `worksites.update`/`delete` | (a) sesión = tutor de la tutelada, o (b) sesión = contraparte |

Props Edit: `can.create_worksites` y `can.manage_worksites`
(lifecycle). CTA Nuevo según create; row edit/toggle/delete según
manage.

Lectura de CC ajenos vía CP = **R-TEN-10** declarado (anclado al
vínculo + permisos).

Circuito: todas las mutaciones del tab exigen
`customers.update` / `providers.update` (mismo cierre que sedes/
usuarios CP), más el permiso worksites de la acción.

### D3 — Bypass BelongsToCompany / CurrentCompany

Actions reciben `Company $owner` (contraparte) validada; crean/
actualizan con `company_id = $owner->id` usando
`withoutGlobalScope('company')` al cargar por id + assert owner.
Slug único por `$owner->id`. Create del tab **fuerza**
`WorksiteStatus::Active` (ignorar payload Inactive).

### D4 — UI modal

Tab `worksites` / i18n centros de coste. ServerTable columnas como
Index (name, billing_center, status + actions). Modal reutiliza
campos de `WorksiteForm` (name, billing_center; status oculto/forzado
en create; visible en edit si manage). Sin panel locations. Tras OK:
refresh table key.

### D5 — Vinculaciones / E2E

Sin Functionality nueva (V-07/V-08 no). V-20 Auditable Worksite ya.
E2E N/A. Actualizar Admin.md (Worksite + tutela + tab CP; create
abierto vs lifecycle tutor).

### Excepciones a standards

- **R-TEN-10:** lectura (y create en tutelada por no-dueño) de
  Worksites con `company_id` ≠ CurrentCompany anclada al vínculo CP.
- Nested bajo customers/providers permitido solo como tab comercial
  (excepción documentada al antiguo “sin nested”).

## Risks / Trade-offs

- [Create abierto] Cualquier tenant con acceso al CP y
  `worksites.create` puede spamear CC en tutelada → Mitigation:
  ciclo de vida solo tutora; soft delete; permisos Spatie.
- [Index tutora vacío de tutelada] Intencional → Mitigation: solo
  tab CP.
- [Props can duales] Confusión UI → Mitigation: documentar
  create vs manage en Admin.md y tests de CTA.

## Migration Plan

Sin migración de esquema. Rutas + Actions + UI + tests + docs.

## Open Questions

Ninguna bloqueante. Cuenta propia = espejo sedes (brief).
