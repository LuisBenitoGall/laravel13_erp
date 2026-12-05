# Design

## Context

CRUD Units Index ya opera con modales Create/Edit y toggle status.
`SetDefaultUnit` + columna BD + seed `unidad` listos. See proposal —
Why. Ficha: Configuración Admin (no ficha Catalog).

## Goals / Non-Goals

**Goals:**
- CTA + modal dropdown (Active only, required) → set default.
- Columna Index con icono centrado.
- Endpoint dedicado + `units.update`.

**Non-Goals:**
- Checkbox en Create/Edit de unidad.
- Product tab / resolve de venta.
- Forzar Active al seed (ya Active).

## Decisions

### D1 — Endpoint dedicado

- `PUT /settings/units/default` body `{ unit_id }` →
  `SetDefaultUnit::handle`.
- Auth: `units.update` (mismo umbral que editar Unit).
- Validación: `unit_id` required, exists, Unit Active
  (`UnitStatus::Active`). Reject Inactive / missing.
- Alternativa descartada: checkbox en UpdateUnit (Luis: CTA aparte).

### D2 — Props Index para el modal

- En `UnitController@index` (o InertiaData):  
  `default_unit_id`, `active_unit_options`
  (`[{id,name,symbol}]` solo Active, orderBy name).
- Modal preselecciona `default_unit_id` si existe.
- Tras éxito: refresh props + `tableKey++` (o `router.reload`).

### D3 — Columna ServerTable

- `UnitResource` + tipo `UnitRow`: campo `is_default: boolean`.
- Columna `por_defecto` (o clave i18n): formatter icono Lucide
  **`Star`** solo si true; `hozAlign: 'center'` / header centrado.
- Filas no default: celda vacía (sin guion ruidoso).

### D4 — CTA layout

- Segundo action en `AppLayout` `actions[]` a la derecha de
  `nueva_unidad` (orden del array = orden visual). Label i18n p. ej.
  `unidad_por_defecto`. Visible si `units.update` (ocultar sin
  permiso; barrera = Policy/Request).

### D5 — Invariante “siempre una”

- UI: Select required, no opción vacía.
- Backend: `required` + SetDefaultUnit no limpia a cero.
- No endpoint “clear default”.

### D6 — Docs / tests

- Nota en ficha Admin Units (o Catalog “UI Admin pendiente” → hecha).
- Pest: set default OK; Inactive 422; sin permiso 403; table incluye
  `is_default`; source CTA/modal/Star.

## Risks / Trade-offs

- [Default actual Inactive] → Modal solo Active: admin debe elegir
  otra Active; no se ofrece Inactive. Mitiga seed Active.
- [Race dos admins] → ya mitigado en `SetDefaultUnit` (transacción).

## Migration Plan

Sin migrate. Rollback = revert UI + ruta.

## Open Questions

Ninguna bloqueante.
