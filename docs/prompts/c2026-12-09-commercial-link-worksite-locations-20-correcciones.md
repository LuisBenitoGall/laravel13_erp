Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-09-commercial-link-worksite-locations
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **MEDIUM** (cascada geo vs `worksites.create`) + **LOW**
  (Pest bulk tutor; exists company_id opcional). No reabran diseño.
Contrato: `openspec/changes/c2026-12-09-commercial-link-worksite-locations/`
Si este prompt y los artefactos chocan, **mandan los artefactos**
(spec/D2: store locations = circuito `.update` + `worksites.create` +
perímetro; modal con cascada geo `workplaces/geo/*`).
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.

## Contexto

Drill-down Direcciones en tab CC OK: nested R-URL-01, authz create
abierto / lifecycle tutora|propia, panel/dialog parametrizados, Admin.md,
suite `CommercialLinkWorksiteLocationsTest` 6/6.

Hallazgos del 25:

1. **MEDIUM (obligatorio)** — D2 / modal: alta abierta exige
   `worksites.create`. La cascada geo
   `WorkplaceController::authorizeGeographyCascade` solo admite
   `worksites.update` (además de workplaces.* / delegations). Un actor
   create-only (sin `.update`) puede POST location pero el dialog
   recibe 403 en `workplaces/geo/*`. La suite actual enmascara el caso
   al dar siempre create+update juntos.
2. **LOW (obligatorio)** — No hay happy-path Pest de bulk
   status/delete del tutor (solo 403 no-tutor).
3. **LOW (opcional)** — `Rule::exists` de bulk solo filtra
   `worksite_id` (sin `company_id` de contraparte); Action ya acota por
   worksite.

## Qué hacer

### 1. Geo accesible con `worksites.create` (MEDIUM — obligatorio)

Archivo: `app/Domains/Admin/Http/Controllers/WorkplaceController.php`

- En `authorizeGeographyCascade`: añadir
  `$user->can('worksites.create')` junto al check de
  `worksites.update`.
- Actualizar el comentario PHPDoc del bloque geo (countries /
  provinces / towns): «workplaces.* o worksites.create|update».

Docs:

- `docs/modules/Admin.md` (fila WorksiteLocation): donde diga cascada
  geo «abierta a `worksites.update`», ampliar a
  `worksites.create` **o** `worksites.update` (sesión + drill-down CP).

Tests:

- Extender o añadir en `WorksiteLocationTest` (o en
  `CommercialLinkWorksiteLocationsTest`): geo countries (y al menos un
  hop provinces/towns) **OK** con solo `worksites.create` (sin
  `worksites.update` ni workplaces.*).
- Mantener el caso existente con solo `worksites.update`.
- Create-only sigue **403** en lifecycle locations (ya cubierto por
  perímetro; no hace falta inventar si ya está).

### 2. Pest bulk tutor OK (LOW — obligatorio)

En `CommercialLinkWorksiteLocationsTest`:

- Tutor (o sesión=contraparte): `POST …/bulk-status` → redirect/OK y
  status persistido; `POST …/bulk-delete` → soft delete.
- Mínimo un happy-path (puede ir en el test tutor ya existente o uno
  nuevo). Mantener los 403 no-tutor de bulk.

### 3. `exists` bulk + company_id (LOW — opcional)

Si es trivial en FormRequests bulk commercial-link: añadir
`->where('company_id', $counterpart->company->id)` (u owner resuelto
sin romper BelongsToCompany). Si no es trivial: **omitir** y nota en
el gate.

## Verificación

```text
php artisan test --compact tests/Feature/Admin/CommercialLinkWorksiteLocationsTest.php tests/Feature/Admin/WorksiteLocationTest.php
```

Pint dirty + PHPStan en tocados PHP.

## Fuera de alcance

- Meter locations en el modal del CC; cambiar Edit worksites sesión
  (salvo el umbral geo compartido).
- Pricing / tab sedes.
- Reabrir design / specs / archive / E2E 40.
- `migrate:fresh` u otros resets de BD local.

## Gate de salida

- [ ] `authorizeGeographyCascade` acepta `worksites.create` |
      `worksites.update`; PHPDoc + Admin.md alineados.
- [ ] Pest: geo OK con solo `worksites.create`; update-only sigue OK.
- [ ] Pest: bulk status/delete tutor (o dueño) happy-path + 403
      no-tutor intactos.
- [ ] (Opcional) exists bulk con `company_id` — o nota de omisión.
- [ ] Suites CommercialLinkWorksiteLocations + WorksiteLocation verdes;
      OpenSpec sin reescritura; sin archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría)
→ 30-testing.
