# Design

## Context

Ver proposal.md — Why. Hoy `product_unit` solo tiene `is_default`
(preferida). Panel = checks + Select default. Brief 3a: base + coef;
3b = MOQ/incremento. Luis: base sí; coef ahora; sin máximo; dos changes.

## Goals / Non-Goals

**Goals:** modelo base+factor; sync/validación; UI columna maestro;
docs/tests.

**Non-Goals:** MOQ/incremento; overrides canal; máximo; kardex; CRUD Unit.

## Decisions

### D1 — Columnas pivote

- `is_base` bool default false.
- `factor_to_base` `decimal(20, 6)`: **1 unidad de esta fila = N unidades
  de la base** (R-BD-02 decimal, no float).
- Base: `is_base=true` y `factor_to_base=1` (forzado en Action).
- Preferida venta: sigue `is_default` (puede coincidir con la base).

### D2 — Invariantes sync (conjunto no vacío)

1. Exactamente un `is_base` ∈ unit_ids.
2. Exactamente un `is_default` ∈ unit_ids (regla actual).
3. Toda fila no-base: `factor_to_base > 0`.
4. Vacío: detach all (sin base/preferida) — se mantiene.

Payload (evolución del actual):

```
unit_ids: int[]
base_unit_id: int|null
default_unit_id: int|null
factors: { [unitId: string]: string|number }  // no-base; base omitida o 1
```

Active/Inactive: mismas reglas que hoy (nuevas Active; vinculadas
Inactive ok).

### D3 — Relación base vs preferida

- Son flags independientes en el pivote.
- Caso habitual: misma Unit es base y preferida.
- Preferida ≠ base válida (p. ej. vende en sacos, stock en kg).
- **No** unificar en un solo campo (rompería venta ≠ stock).

### D4 — UI

- Tab en **dos columnas** iguales (`grid md:grid-cols-2`):
  - **Izquierda — Maestro UoM:** lista de adoptadas; radio/select Base;
    input coef por alternativa; Select preferida/venta.
  - **Derecha — Cantidades:** placeholder i18n “próximamente” / vacío
    estructural para 3b (sin campos editables de MOQ).
- Filas por unidad adoptada (checkbox + coef si no base) mejor que solo
  lista plana de checks sin coef visible.

### D5 — Migración datos

- Filas existentes: `is_base=false`, `factor_to_base=1` temporalmente;
  si hay preferida, **promoverla a base** en migración de datos (o
  exigir re-guardar). Preferido: data migration — si `is_default`,
  set `is_base=true` y factor 1; si varias default (no debería), una
  sola. Productos sin unidades: sin cambio.
- Tras migrate, productos con unidades quedan válidos (base=preferida).

## Risks / Trade-offs

- [Factor 0 / negativo] → Mitigation: validación `> 0`.
- [Usuario cambia base] → Mitigation: Action normaliza factores; UI
  avisa que debe revisar coef (copy i18n opcional).
- [Decimales 6 vs 3/4/2 dinero] → Mitigation: factor de conversión ≠
  precio; 6 decimales para ratios (documentar en design/Catalog).

## Migration Plan

1. Alter `product_unit` + backfill base=preferida.
2. Sync/Request/InertiaData.
3. Panel 2 columnas + i18n + Pest + docs.

Rollback: drop columnas nuevas (tras backup); UI vuelve a solo default.

## Open Questions

Ninguna bloqueante.
