# Design

## Context

Ver proposal.md — Why. `WorksiteLocationsPanel` es compartido por Edit
sesión y drill-down comercial. Resource ya expone campos sueltos; el
table endpoint filtra hoy vía `address_label`.

## Goals / Non-Goals

**Goals:**

- Cinco columnas filtrables (string/like); label CP; mismo layout en
  ambos circuitos; backend filtrable en sesión + nested.

**Non-Goals:**

- Index Worksites; modal location; selects geo en filtros; authz;
  pricing.

## Decisions

### D1 — Un solo panel UI

Cambiar columnas solo en `WorksiteLocationsPanel`. Orden: Dirección →
CP → Población → Provincia → País → fecha alta → principal (+
acciones). Titles i18n: `direccion`, clave corta **CP** (p. ej. `cp`
o literal acordado en i18n), `poblacion`, `provincia`, `pais`.

### D2 — Filtros string / like

| Field UI | Filter backend |
|----------|----------------|
| `address` | columna `worksite_locations.address` |
| `cp` | columna `cp` |
| `town_name` | whereHas `town.name` (o join) |
| `province_name` | whereHas `town.province.name` |
| `country_name` | whereHas `town.province.country.name` |

TableRequest filterable: esos cinco (+ status/search si ya existen).
Retirar dependencia de filtro `address_label` en UI y en filterUsing
compuesto (o dejar no usado).

### D3 — `address_label` en Resource

Retirar del Resource **si** ningún otro consumidor lo usa tras el
change; si hay duda en apply, mantener la clave pero no usarla en
columnas. Preferencia: retirar y actualizar tests.

### D4 — Vinculaciones / E2E

Sin Functionality nueva. E2E N/A. Docs Admin.md solo si documentan
columnas del listado.

## Risks / Trade-offs

- [Tabla ancha] Cinco geo + fecha + principal → Mitigation: widthGrow /
  scroll horizontal ServerTable habitual.
- [Filtro país/provincia por nombre] Colisiones de nombre → Mitigation
  aceptable; selects geo = NonGoal.

## Migration Plan

Sin migración de esquema. UI + table filters + tests.

## Open Questions

Ninguna bloqueante.
