# Design

## Context

Ver proposal.md — Why. `WorkplaceResource` ya expone `address`, `cp`,
`town_name`, `province_name`, `country_name`. Index y panel CP hoy:
nombre, población, CP (label largo), principal, estado. Espejo del
change `worksite-location-columns` (filtros like), sin `address_label`
compuesto.

## Goals / Non-Goals

**Goals:**

- Cinco columnas geo filtrables; label CP; mismo layout sesión + CP;
  backend filterable.

**Non-Goals:**

- Form/modal Workplace; selects geo; worksite locations; authz.

## Decisions

### D1 — Columnas alineadas en dos UIs

Orden sugerido: Nombre → Dirección → CP → Población → Provincia →
País → Principal → Estado (+ acciones). Actualizar
`Workplaces/Index.tsx` y `CommercialLinkWorkplacesPanel.tsx` (no
comparten componente hoy; mantener parity manual o extraer columnas
compartidas si 20 lo ve barato).

Titles i18n: `direccion`, **CP** (clave corta `cp` o equivalente),
`poblacion`, `provincia`, `pais`.

### D2 — Filtros string / like

| Field | Backend |
|-------|---------|
| `address` | columna `workplaces.address` |
| `cp` | columna `cp` |
| `town_name` | whereHas `town.name` |
| `province_name` | whereHas `town.province.name` |
| `country_name` | whereHas `town.province.country.name` |

`WorkplaceTableRequest` + `CommercialLinkWorkplaceTableRequest`:
añadir filterables (y sortables razonables). Controllers: `filterUsing`
o joins como en locations/delegaciones. Reusar patrón de
`DelegationWorkplaceTableRequest` si ya filtra geo por nombre.

### D3 — Tipos TS

Extender `WorkplaceRow` (Index) con `address`, `province_name`,
`country_name` para las columnas.

### D4 — Vinculaciones / E2E

Sin Functionality nueva. E2E N/A. Admin.md solo si documenta columnas.

## Risks / Trade-offs

- [Tabla ancha] → Mitigation: widthGrow / scroll ServerTable.
- [Duplicación Index vs panel CP] → Mitigation: parity en tasks; opcional
  helper de columnas compartido.

## Migration Plan

Sin migración de esquema. UI + filters + tests.

## Open Questions

Ninguna bloqueante.
