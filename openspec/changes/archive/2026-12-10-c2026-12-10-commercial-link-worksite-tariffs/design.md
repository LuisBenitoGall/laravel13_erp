# Design

## Context

See `proposal.md` — Why. Pool CP (`customer_provider_tariffs`) y
resolve desde tarifa default del CP ya hechos. `worksites` sin rates
embebidos. `ResolveStartingSalePrice` ya acepta `?Worksite` (pactado)
pero la ficha aún no usa CC. Brief: N+default por provider; cascada
CC→CP→PVP; UI A/B.

## Goals / Non-Goals

**Goals:** tabla pivote; Actions espejo CP; UI gestión; cascada
resolve; docs.

**Non-Goals:** override pedido; márgenes; pulido UI tab Tarifas
cliente; rates embebidos en `worksites`; productos excluidos.

**Excepciones:** ninguna. **E2E:** N/A. **Ficha módulo nueva:** no.

## Decisions

### D1 — Tabla y modelo

- `worksite_provider_tariffs` / `WorksiteProviderTariff` (Admin).
- Columnas: `worksite_id`, `provider_id` (FK companies), `tariff_id`,
  `is_default`, Auditable, timestamps, softDeletes.
- Unique `(worksite_id, provider_id, tariff_id)` (vivas).
- ≤1 default por `(worksite_id, provider_id)` vía Action.
- Sin `discount_rate` en pivote.

### D2 — Reglas de pool (espejo CP)

- Tariff: `company_id` = `provider_id` de la fila = sesión en
  mutaciones UI; Active; no soft-deleted.
- Primera asignación del par → `is_default=true`.
- Set default desmarca otras del mismo par.
- Detach default con restantes → promover otra del mismo par.
- Duplicado → reject.
- **No** sync `pricing_mode` del CP al tocar pool CC (el mode sigue
  en el CP; CC solo aporta % si mode=discount).

### D3 — UI (decisión brief A/B)

**Elegida: ambas superficies, un solo panel, `provider_id` = sesión.**

1. **Edit Worksite sesión** (`Worksites/Edit`): tab/sección Tarifas
   — pool del CurrentCompany sobre ese CC (propios o del perímetro
   que ya edita el maestro).
2. **Circuito cliente**: mismo panel embebido donde ya se gestiona el
   CC (dialog/flujo `CommercialLinkWorksites*`) cuando
   `canManage` worksites — imprescindible para CC con
   `company_id` = contraparte (caso ACME/PROVEX sobre el mismo CC
   del cliente).

Rutas nested R-URL-01, p. ej.
`/admin/companies/worksites/{worksite}/tariffs*`.
Authz: permiso de update del Worksite (maestro
`worksites.update` y/o reglas commercial-link ya usadas para mutar
ese CC). Assignments siempre con `provider_id` = CurrentCompany.

**Descartado:** solo tab Edit cliente sin Edit Worksite (rompe CC
propios del vendedor); solo Edit Worksite sesión (rompe CC de
contraparte).

Acciones de fila: iconos (Star / Trash2 + ConfirmDialog) alineados
al patrón del ERP (no textos «Quitar»).

### D4 — Cascada resolve

- Extender `ResolveEffectiveCustomerPricing::handle(CP, ?Worksite)`:
  - mode none / margin: igual (margin ignora tarifas).
  - mode discount:
    1. si worksite ≠ null → default
       `WorksiteProviderTariff` where worksite_id +
       provider_id = CP.provider_id → rate; source `worksite`
    2. else / vacío → default `CustomerProviderTariff`; source
       `customer`
    3. else → PVP; source `pvp`
- `ResolveStartingSalePrice`: pasar `$worksite` al resolve de ficha
  (hoy solo lo usa el lookup de pactado).
- Ampliar `source` / `sheet_source` con `worksite` donde aplique.

### D5 — Vinculaciones / docs

- V-07/V-08: no Functionality nueva.
- V-20: sí Auditable.
- R-TEN-05 / R-TEN-07: provider_id = sesión; exists tariff acotado.
- Glossary: término asignación CC×provider si falta.
- Admin.md / Catalog.md / roadmap.

## Risks / Trade-offs

| Riesgo | Mitigación |
|--------|------------|
| Authz CC contraparte | Reusar gates commercial-link worksites |
| Olvidar pasar worksite al resolve | Task + test StartingSalePrice |
| Confusión con F2 embebido | Docs: pivote ≠ columnas worksites |

## Migration Plan

1. Migración + model/Actions.
2. Rutas + UI (Edit Worksite + embed comercial).
3. Resolve + StartingSalePrice + tests.
4. Docs. Rollback = revert migraciones.

## Open Questions

Ninguna.
