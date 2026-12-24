# Design

## Context

Ver proposal.md — Why. Brief:
`docs/prompts/c2026-12-23-inventory-store-bins.md`.
Zonas UI archivadas. Hoy: `StoreBin` con `code` sin `status`;
`CreateStoreBin` acepta código completo y no tiene HTTP; tab
Zonas solo edita la zona.

E2E §4: **N/A** (CRUD nested; Feature HTTP basta).

Boost MCP no disponible: se reutilizan Actions, Policies
nested y ServerTable ya presentes.

## Goals / Non-Goals

**Goals:**

- Página nested de huecos de una zona + ServerTable.
- Alta por tramos; servidor compone el código.
- `status` Active/Inactive; alta Active.
- Autorización `stores.update` del Store padre.

**Non-Goals:**

- Editar código; cambiar de zona; borrar hueco; Show.
- Generador; canvas; stock.
- Functionality nueva; Index global; tab Huecos.

## Decisions

### D1 — UI: página nested, no diálogo de listado

- Cientos de huecos no caben en el diálogo de zona.
- `GET /admin/stocks/stores/{store}/zones/{zone}/bins`
  Inertia: contexto almacén + zona, ServerTable, alta.
- `backHref` = Edit del almacén con tab `zonas`
  (`?tab=zonas`; Edit controla el tab activo).
- Alternativa: panel que sustituye la tabla de zonas en el
  mismo Edit. Descartada: satura el Edit y complica Volver.
- Alternativa diálogo con tabla: descartada (espacio).

### D2 — Listado ServerTable

- Kernel: listados = `<ServerTable>`.
- `GET …/bins/table` scoped a `{zone}` y `{store}`.
- Columnas: código, status, creado. Acciones: activar /
  desactivar. Sin lápiz de código. Sin borrar.
- `table` registrada antes de rutas con `{bin}`.

### D3 — Rutas y authz

Prefijo ya `/admin` + `stocks` + `module:stocks`.
`scopeBindings`: `{zone}` ∈ `{store}`; `{bin}` ∈ `{zone}`.

| Método | URI | Nombre |
|---|---|---|
| GET | `stores/{store}/zones/{zone}/bins` | `stocks.stores.zones.bins.index` |
| GET | `stores/{store}/zones/{zone}/bins/table` | `stocks.stores.zones.bins.table` |
| POST | `stores/{store}/zones/{zone}/bins` | `stocks.stores.zones.bins.store` |
| PATCH | `stores/{store}/zones/{zone}/bins/{bin}/status` | `stocks.stores.zones.bins.status` |

- Policy `StoreBin`: company + `stores.update` del Store
  (igual que zona). Tabla = update del padre.
- Sin PUT de código. Sin DELETE.
- Fila de zona: acción Huecos además de Editar;
  `actionsColumnSlots` = 2.

### D4 — Tramos y CreateStoreBin

- HTTP store exige `segments` mapa segmento → valor, no
  `code` libre.
- Cada valor: `A-Z0-9` 1–16 (plantilla vigente). Mayúsculas.
- Componer: `ZONE` + `-` + valores en el orden de
  `template.segments`.
- Reusar validación `assertBinCode` y unique withTrashed.
- `CreateStoreBin` pasa a aceptar tramos (o payload ya
  compuesto internamente tras validar tramos). Tests de
  contrato que pasan `code` se adaptan: el Action de
  persistencia sigue comprobando el código compuesto.
- Alternativa: seguir pidiendo `code` y partir en UI.
  Descartada (Luis: tramos; servidor manda).

### D5 — Status

- Migración: `store_bins.status` string, default `active`.
  Filas actuales → Active.
- Enum `StoreBinStatus` Active/Inactive + `canTransitionTo`
  (R-CAP-06), mismo patrón que `StoreStatus`.
- Action `UpdateStoreBinStatus`. PATCH status.
- Inactive no toca unique ni `deleted_at`.
- SoftDeletes del contrato se mantienen; la UI no borra.

### D6 — Sin edición de código ni Show

- Brief: recorte cerrado sin edición ni ficha. No se
  inventan.
- Consecuencia: un tramo mal tecleado se corrige
  desactivando y creando otro código; el erróneo sigue
  ocupado. Oleada posterior puede añadir edición por
  tramos si Luis lo pide.
- Alternativa incluir edición ahora: fuera de este
  contrato; Luis la pide en revisión si la quiere.

### D7 — Tests a actualizar

- `StoreBinTest` de contrato: alta sigue unique/plantilla;
  añade status Active.
- Tests HTTP nuevos para nested bins.
- Purpose vivo de zones y map-contract ya apunta a
  `inventory-store-bins`.

## Risks / Trade-offs

- [Typo sin edición] → D6; unique no recicla.
- [Zona de otro almacén] → scoped binding 404.
- [Plantilla de 1 segmento] → un solo campo de tramo.
- [Rename de zona tras huecos] → cascada vigente; la
  página de huecos muestra códigos nuevos al recargar.

## Migration Plan

- `php artisan migrate` añade `status`. Rollback = down
  de esa migración + revertir código.
- Sin `migrate:fresh`. Tests con BD de test.

## Open Questions

Ninguna. Edición de código queda fuera (D6); si Luis la
quiere en este corte, se reabre el change antes de apply.
