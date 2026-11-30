# Design

## Context

Ver proposal.md — Why. `Unit` global Admin (`units`, Active/Inactive).
Product sin unidad. Patrón sync: `SyncCompanyCurrencies` +
`CompanyCurrenciesPanel` (ids + default obligatorio si hay set; vacío
ok; Inactive ya vinculada permitida; nuevas deben Active).

## Goals / Non-Goals

**Goals:** N:N + preferida; tab Unidades; docs; tests.

**Non-Goals:** coeficientes; stock/venta/compra; CRUD Unit; precios.

## Decisions

### D1 — Pivote `product_unit`

- Tabla `product_unit`: `product_id`, `unit_id`, `is_default` bool,
  timestamps; unique (`product_id`,`unit_id`); índice product.
- Relación `Product::units()` BelongsToMany + `withPivot('is_default')`.
- **No** `products.unit_id` redundante: la preferida = fila
  `is_default=true` (espejo monedas). Helper `preferredUnit()` opcional.
- **Alternativa rechazada:** solo `unit_id` 0..1 (opción A del brief).

### D2 — Reglas preferida (= monedas)

- `unit_ids` present array; puede ser `[]` → detach all; `default_unit_id`
  null.
- Si `unit_ids` no vacío: `default_unit_id` **obligatorio** y ∈ ids.
- Preferida fuera de adoptadas → 422.
- Nuevas ids: Unit debe existir y estar **Active**; ids ya vinculados
  pueden seguir Inactive.
- Auth: `catalogue.update` + product de company (Policy update).

### D3 — API

- `PUT|POST products/{product}/units` → `SyncProductUnits` +
  `SyncProductUnitsRequest` (`unit_ids`, `default_unit_id`).
- Edit Inertia: `unit_options` (Active) + `units` vinculadas (con
  status/is_default) + `default_unit_id` vía Support tipo
  `ProductUnitInertiaData` (espejo `CompanyCurrencyInertiaData`).
- Sin exigir `units.*` al usuario Catalog.

### D4 — UI tab

- Orden tabs: General → Imágenes → Documentos → **Unidades** (asociación
  operativa tras adjuntos; clasificación sigue en General).
- `ProductUnitsPanel`: checkboxes catálogo + Select default; FormActions
  Guardar; `canUpdate` desde `catalogue.update`.
- Labels: `{symbol} — {name}` (symbol opcional).

### D5 — Docs

- `Catalog.md`: entra vínculo + tab; quitar unidades del «No entra».
- `module-map.md`: Catalog consume Unit (ya anunciado; marcar hecho).

## Risks / Trade-offs

- [Dos defaults] → Mitigation: sync pone `is_default` solo en el id
  elegido; resto false.
- [Lista Units larga] → Mitigation: checklist scrollable / search later;
  seed v1 es manejable; no ServerTable en tab v1.

## Migration Plan

1. Migración pivote + model relation.
2. Action/Request/ruta + Edit props.
3. Panel + i18n + docs + Pest.

Rollback: drop pivote; quitar tab.

## Open Questions

Ninguna bloqueante.
