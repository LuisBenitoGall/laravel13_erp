# Design

## Context

Ver proposal.md — Why. Brief:
`docs/prompts/c2026-12-23-inventory-store-zones.md`.
Contrato archivado: `inventory-store-map-contract`. Hoy:
`has_map`, `StoreZone`, `StoreBin`, `EnableStoreMap`,
`CreateStoreZone`; Edit sin tabs; `StoreResource` sin
`has_map`; sin rutas de zonas. Nested ServerTable de
referencia: direcciones de Worksite.

E2E §4: **N/A** (CRUD de ficha; Feature HTTP basta).

Boost MCP no disponible: se reutilizan rutas nested,
Policies y ServerTable ya presentes.

## Goals / Non-Goals

**Goals:**

- Tabs + HTTP nested + rename con cascada.
- ServerTable de zonas del almacén (kernel listados).
- Autorización `stores.update` sobre el Store padre.

**Non-Goals:**

- Delete zona; apagar mapa; CRUD huecos; canvas.
- Functionality nueva; Index global de zonas.
- Cambio de esquema (tablas ya existen).

## Decisions

### D1 — Listado: ServerTable anidado

- El brief dejaba ServerTable vs panel. Kernel: listados =
  `<ServerTable>`. Worksite locations ya usa tabla nested.
- `GET /admin/stocks/stores/{store}/zones/table`.
- Alternativa panel simple: descartada (estándar y filtros).

### D2 — Tabs y Edit

- `Inventory/Stores/Edit` pasa a `RecordEditLayout`:
  tab `general` = `StoreForm` actual; tab `zonas` =
  panel mapa + ServerTable + diálogo alta/edición.
- Create de almacén **sin** tabs ni mapa.
- `StoreResource` expone `has_map`.
- Encender: control en tab Zonas si `has_map` es false;
  no hay control para apagar.
- i18n es/en/ca. Form kit + `form-layout-polish`.
- Mutaciones de zona: R-FE-10 (refresco in situ de la
  tabla nested, sin remount del Edit).

### D3 — Rutas y authz

Prefijo ya `/admin` + `stocks` + `module:stocks`.

| Método | URI | Nombre |
|---|---|---|
| PATCH | `stores/{store}/map` | `stocks.stores.map.enable` |
| GET | `stores/{store}/zones/table` | `stocks.stores.zones.table` |
| POST | `stores/{store}/zones` | `stocks.stores.zones.store` |
| PUT | `stores/{store}/zones/{zone}` | `stocks.stores.zones.update` |

- `{zone}` scoped: pertenece a `{store}`; si no, 404.
- Policy `StoreZone`: pertenencia company + `stores.update`
  (Edit ya exige `update` del Store). `viewAny` tabla =
  mismo update del padre (no hay Edit de solo lectura).
- Enable map: `StorePolicy::update`.
- Sin ruta DELETE.
- `stores/{store}/zones/table` registrada **antes** de
  `{zone}`.
- Alternativa Functionality `store-zones`: descartada
  (Luis: dentro de Almacenes).

### D4 — Actions

- Reusar `EnableStoreMap` y `CreateStoreZone`.
- Nueva `UpdateStoreZone`: transacción; lock store;
  `sessionZone` + store padre = ruta; unique code
  `withTrashed`; si cambia plantilla y
  `bins()->withTrashed()->exists()` → rechazo.
- Cascada rename: para cada bin `withTrashed` de la zona,
  sustituir solo el primer tramo (`PCK-…` → `PIC-…`).
  Precalcular códigos nuevos; si unique `(store_id, code)`
  choca con hueco de **otra** zona, abortar todo.
- Unique de zona incluye eliminadas (ya en contrato).

### D5 — UI plantilla

- Checkboxes de segmentos canónicos; preview
  `{CODE}-A-01-01-A` según segmentos marcados.
- No textarea JSON.
- Si `has_bins`, plantilla solo lectura.

### D6 — Tests a actualizar

- `StoreTest` hoy afirma Edit sin `has_map` en UI: Edit
  sí puede mostrar mapa en tab Zonas; Create e Index no.
- PUT Store sigue sin aceptar `has_map`.

## Risks / Trade-offs

- [Rename con unique intermedio] → calcular todos los
  códigos nuevos, comprobar colisiones, luego persistir;
  unique `(store_id, code)` no incluye deleted_at.
- [Huecos de otra zona ya usan PIC-…] → abortar; el
  usuario elige otro código de zona.
- [Plantilla + huecos soft-deleted] → bloquear plantilla
  también si solo hay huecos eliminados.

## Migration Plan

- Sin migración. Rollback = revertir código y rutas.
- Tests Feature; sin `migrate:fresh`.

## Open Questions

Ninguna.
