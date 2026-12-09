# Design

## Context

Ver proposal.md — Why. Estado actual: `Modules/Edit` tab Functionalidades usa
`ServerTable` anidado; `MenuCatalogCache` ordena por `sort` ASC NULLS LAST +
`slug`; `RealignMenuCatalog::apply*FunctionalitySort` escribe `(index+1)*10`
desde `FUNCTIONALITY_MAP` y **pisa** cualquier orden previo. Columna `sort`
ya existe. Brief: preferencia tabla DnD, fallback modal; pregunta abierta
Realign vs orden manual.

## Goals / Non-Goals

**Goals:**

- UI operable para fijar el orden de Functionalities de un Module.
- Persistencia AJAX sin full reload Inertia; menú coherente tras invalidar cache.
- Realign/seed no destruyen un `sort` ya asignado (manual gana).

**Non-Goals:**

- Reordenar Modules (raíces del menú).
- DnD dentro de filas de `ServerTable`/Tabulator (paginación/filtros ≠ orden
  total del módulo).
- Editar `sort` numérico a mano en formularios.
- Nueva Functionality / permiso comodín / ítem de menú.
- Migración de columna `sort`.
- E2E Pest browser (N/A — no flujo `e2e.md` §4).

## Decisions

### D1 — UI: modal + CTA (no DnD en ServerTable)

**Decisión:** CTA en ActionBar del Edit de Module (visible con permiso
`functionalities.update`, alineado al tab Functionalidades / siempre en Edit)
abre un Dialog con lista completa de Functionalities del módulo (no soft-deleted),
cards con **label locale actual** (fallback `name`), ordenadas por criterio de
menú actual; reordenado con `@dnd-kit`; al soltar o al confirmar (botón
Guardar orden — ver D3) se persiste.

**Descartado:** DnD en Tabulator — el brief lo admitía como preferencia, pero
ServerTable es server-side paginado/filtrable; arrastrar una página no define
el orden canónico del módulo. El modal con el set completo es el contrato de
este change.

### D2 — Realign / seed: no pisar `sort` no-NULL

**Decisión (A — manual gana):**
`applySettings|Companies|Hr|ProductsFunctionalitySort` (y equivalentes) SHALL
asignar `sort = (index+1)*10` **solo** cuando el registro tiene `sort` NULL.
Filas con `sort` numérico se dejan intactas. Provisión de Functionality nueva
sin sort: el create o el siguiente realign rellena NULL.

**Descartado (B):** Realign canónico siempre — invalidaría el DnD en cada
seed/realign; incompatible con el objetivo del brief.

### D3 — Persistencia: payload ordenado de IDs + optimistic UI

**Decisión:** `PUT` (o `PATCH`) JSON
`/admin/settings/modules/{module}/functionalities/reorder` con
`{ "ordered_ids": [id, ...] }` — permutación exacta de **todas** las
Functionalities no eliminadas del `module_id`. Action transaccional asigna
`sort = (posición+1)*10`. Authz: `Gate`/`authorize` `update` sobre cada
Functionality o Policy Module + `functionalities.update`. 422 si faltan/sobran
IDs o IDs ajenos al módulo. Tras éxito: `MenuCatalogCache::forget()`;
respuesta JSON `{ ok: true }` (o lista mínima); UI actualiza orden local y
puede `setKey` del ServerTable para refetch sin `router.reload()`.

**Cliente:** `patchJson` / `useHttp` (R-FE-03); `@dnd-kit/core` + sortable
(ya en `libraries.md`).

**Descartado:** un PATCH por fila; editar `sort` en UpdateFunctionality modal.

### D4 — Permiso y visibilidad CTA

**Decisión:** mismo permiso que editar Functionality: `functionalities.update`.
Sin update → sin CTA / 403 en endpoint. SA bypasea Spatie como siempre; catálogo
global (sin tenant en Functionality).

### D5 — Vinculaciones V-01..V-20

No hay entidad nueva. V-07/V-08 no. V-20 Auditable: update de `sort` vía Action
debe pasar por Eloquent (timestamps/`updated_by` si Auditable aplica hoy al
modelo). Resto N/A. Ficha `docs/modules/Admin.md`: documentar CTA + modal.

### D6 — E2E

N/A — no toca flujos de `e2e.md` §4.

## Risks / Trade-offs

- [Realign parcial] Mapa fijo ya no reordena filas tocadas → Mitigation: D2
  documentada; ops que quieran resetear un module pueden NULL-ificar sort o
  tool futuro (fuera de alcance).
- [Lista larga] Módulos con muchas Functionalities en un modal → Mitigation:
  scroll en Dialog; sin virtualización en este slice.
- [Menú shared props] Tras reorder, aside puede quedar stale hasta next
  navigation → Mitigation: forget cache + si el layout recibe menú en props,
  `router.reload({ only: [...] })` parcial **solo si** el shared prop lo exige;
  preferir forget + refetch menú existente si hay hook; 20 verifica patrón
  actual de `MenuBuilder` en HandleInertiaRequests.
- [Concurrencia] Dos operadores reordenan → last write wins; aceptable catálogo SA.

## Migration Plan

1. Backend Action + Request + ruta + ajuste Realign.
2. UI modal + CTA + i18n.
3. Tests + Admin.md.
4. Sin migrate:fresh; sin dump.

## Open Questions

Ninguna bloqueante. D2 cierra el A/B del brief (opción A).
