# Design

## Context

Worksite Company-owned ya tiene Edit con `RecordEditLayout`: tab
General (form) + tab Direcciones (placeholder). Ver proposal.md — Why.

Workplace lleva **una** dirección embebida (`address`/`cp`/`town_id`/
`featured`). Aquí el CC necesita **N** filas hijas. Geo cascade y
endpoints viven hoy bajo `admin.workplaces.geo.*`.

E2E `docs/standards/e2e.md` §4: **N/A**.

## Goals / Non-Goals

**Goals:**

- Modelo + tenancy + CRUD nested usable en el tab.
- Featured ≤1 / Worksite; mass status/delete; CTAs de barra Edit.
- Docs glosario / Admin.md / module-map.

**Non-Goals (design-level):**

- Extraer Address polimórfica o mover geo a un servicio HTTP global
  salvo reutilizar rutas Workplace existentes.
- Autoselección de featured en documentos (solo persistir flag).

## Decisions

### D1 — Tabla hija con `company_id` denormalizado

Columnas: `id`, `company_id`, `worksite_id`, `address`, `cp`,
`town_id` (nullable FK `towns`), `featured` bool default false,
`status` (enum Active/Inactive, default Active), `created_by`,
`updated_by`, timestamps, `deleted_at`.

`company_id` = `worksite.company_id` al crear (R-TEN-01 +
`BelongsToCompany`). Queries siempre acotan `worksite_id` del padre
**y** company de sesión.

Alternativa descartada: solo `worksite_id` sin `company_id` (choca
R-TEN-01 / global scope).

### D2 — Authz: reutilizar `worksites.*` (sin Functionality nueva)

Policy `WorksiteLocationPolicy` (o métodos en controller) delegan en
permisos del Worksite padre: list/create → `worksites.update` (o
`view`+`update` según convención de hijos Admin); mass/delete →
`worksites.update` / `worksites.delete` alineado a Products-under-
permission-of-parent. **Sin** menú ni slug Functionality nuevo (V-08
no). V-07: no nuevos permisos Spatie.

Alternativa descartada: Functionality `worksite-locations` (sobrepeso
para hijo de ficha).

### D3 — Rutas nested (R-URL-01)

Bajo prefix `companies`:

- `GET …/worksites/{worksite}/locations/table`
- `POST …/worksites/{worksite}/locations` (store)
- `PUT/PATCH …/worksites/{worksite}/locations/{location}`
- `DELETE …/worksites/{worksite}/locations/{location}`
- `POST …/worksites/{worksite}/locations/bulk-status`
- `POST …/worksites/{worksite}/locations/bulk-delete`
- Toggle status fila opcional (PATCH) si se usa row action toggle

Binding: `location` debe pertenecer al `worksite` + company (abort
404). Named `admin.worksites.locations.*`.

Destroy del **Worksite** desde Edit: reutilizar
`DELETE admin.worksites.destroy` ya existente (solo UI ConfirmDialog).

### D4 — Geo: reutilizar endpoints Workplace

Cascada país→provincia→town vía
`/admin/companies/workplaces/geo/...` (mismo catálogo). No duplicar
rutas salvo que authorize de Workplace bloquee a quien solo tiene
`worksites.*` — en ese caso **exponer las mismas tres rutas** bajo
`worksites/geo/...` o un path neutro `companies/geo/...` con gate
`worksites.update` **o** `workplaces.update`. Preferencia: path
compartido `companies/geo/*` autorizado si el actor puede actualizar
workplaces **o** worksites (mínimo cambio; 20 elige la variante más
corta que no deje 403 a managers con solo worksites).

### D5 — Featured ≤1 por Worksite

Igual que Create/Update Workplace: en transacción, si
`featured=true`, desmarcar hermanas del mismo `worksite_id`. Primera
location del CC: **featured=true por defecto** (paralelo primer
Workplace). Soft-deleted no cuentan como “ya hay principal” para el
default de alta, pero unicidad solo entre no trashed.

### D6 — UI

- Panel `WorksiteLocationsPanel` en tab `addresses`: `<ServerTable>`
  scoped al worksite; columnas: dirección formateada (Resource
  `address_label` o join town.province.country), `created_at`
  (`fmt.date`, **sin** filtro date obligatorio), `featured` (Sí/vacío
  o Principal), row actions edit + toggle/delete; `massActions`
  activate/deactivate/delete (patrón Products).
- Modal Dialog create/edit: address, cp, selects geo, Switch
  Principal, status; FormKit + i18n.
- `AppLayout` actions en Edit: «Añadir dirección» (abre modal create;
  **siempre** visible) + «Eliminar» (ConfirmDialog → destroy
  Worksite → Index). Coordinar estado modal entre barra y panel
  (lift state en `Edit.tsx` o callback/ref).

### D7 — Status en listado

Columna Status **no** en el Index del tab (brief). Status vive en
modal + mass/toggle. Enum `WorksiteLocationStatus` Active/Inactive
(o reutilizar string enum hermano si el proyecto unifica; preferir
enum propio en Admin).

### D8 — Vinculaciones §6

| Id | Respuesta | Implicación |
|---|---|---|
| V-07 | No (reuso `worksites.*`) | Sin PermissionSeeder nuevo |
| V-08 | No | Sin menú |
| V-11 | N/A consumidor | Entidad hija de Worksite |
| V-20 | Sí | Auditable |
| Resto | No | Sin eventos de dominio nuevos |

module-map: añadir `WorksiteLocation` bajo Admin junto a Worksite.

Excepciones a standards: **ninguna**.

## Risks / Trade-offs

- [403 en geo si solo `worksites.*`] → D4 path/gate compartido.
- [Huérfanos si se borra Worksite] → FK `worksite_id`
  `cascadeOnDelete` o soft-delete en cascada documentada; preferir
  cascade hard de locations al forceDelete; en soft delete del padre,
  locations siguen acotadas por worksite (listado Edit inaccesible).
- [Mass delete vs featured] → tras bulk, si no queda featured Active,
  no auto-promover en este change (documentar; opcional 20: si queda
  exactamente una Active, no forzar featured).

## Migration Plan

1. Migración create `worksite_locations`.
2. Backend + routes + UI panel/modal/CTAs.
3. Tests + docs + validate.
4. Rollback: drop table + revert código.

## Open Questions

Ninguna bloqueante.
