# Design

## Context

Ver proposal.md — Why. Brief:
`docs/prompts/c2026-12-23-inventory-stock-kardex.md`.
Mapa usable. Product ya tiene `stock_management` y
unidades. Unidades es el patrón de catálogo global.

E2E §4: **N/A**.

Boost MCP no disponible: se reutilizan Units, StoreBin
y Product.

## Goals / Non-Goals

**Goals:**

- CRUD global de tipos + semilla de 4.
- Kardex persistible con saldo de almacén.
- Action de apuntar `s`/`r`/`y`.

**Non-Goals:**

- UI de saldo o alta manual (7/8).
- Traspaso `x`, StockTotal, lotes, series.

## Decisions

### D1 — Naming y dominio

- Tipo: **`StockMovement`**, tabla `stock_movements`,
  dominio **Admin** (catálogo global, como `Unit`).
- Línea: **`Stock`**, tabla `stocks`, dominio
  **Inventory**, `BelongsToCompany`.
- Glosario: alta «Tipo de movimiento de stock».
- Alternativa tipos en Inventory: descartada (Configuración
  = catálogos Admin).

### D2 — Functionality y rutas de tipos

- Slug **`stock-movements`**, Module `settings`.
- URIs `/admin/settings/stock-movements*` (mismo prefijo
  que Units). R-URL-01.
- CRUD como Unidades: ServerTable, modal, toggle, delete.
- Nombre string, sin translations (como Units).
- Acrónimo máx. 8, unique entre no borrados.
- Acrónimo y signo inmutables tras el alta (el signo
  define el histórico).
- Alternativa slug `stock_movements`: descartada (kebab).

### D3 — Status, borrado y semilla

- Active/Inactive + soft delete (patrón Units).
- Inactive: no se usa en líneas nuevas.
- Semilla idempotente: `EM`/`SM`/`TA`/`DI` Active.
- No borrar sembrados. No borrar si hay líneas `stocks`.
- Alternativa nacer sin status: descartada (CRUD como
  Unidades).

### D4 — Schema `stocks`

- `company_id`, `product_id`, `store_id` required.
- `store_bin_id` nullable.
- `stock_movement_id`, `unit_id`.
- `qty` y `result` `decimal(20,3)` (R-BD-02, 3 decimales
  de cantidad). Cast `decimal:3`.
- Sin `deleted_at`. Auditable `created_by` (sin
  `updated_by` de negocio: no se edita).
- Índices `(company_id, product_id, store_id, id)` para
  el último saldo.
- Alternativa 2 decimales v1: descartada (R-BD-02).
- Alternativa `result` también por hueco: descartada
  (debate: grano almacén).

### D5 — Resolución de unidad

- Si el producto tiene unidades adoptadas: unidad
  **base** (`is_base`). El debate dijo «unidad del
  producto»; en v2 la de stock es la base.
- Si no tiene: Unit global `is_default`.
- Snapshot `unit_id` en la línea.
- Alternativa unidad preferida/venta: descartada (stock
  ≠ venta).

### D6 — Action RecordStock

- Transacción; lock del store; último `result` por
  producto+almacén (0 si no hay).
- `qty` > 0. `s`/`y` suman; `r` resta. Negativo OK.
- Mapa off: `store_bin_id` null (rechazar si viene).
- Mapa on: hueco required, del mismo store, Active.
- Tipo Inactive o signo `x`: rechazo.
- Producto/almacén de otra company: rechazo (R-TEN-05).
- Almacén Inactive: rechazo (un almacén apagado no
  recibe stock).
- Sin HTTP de kardex. Tests llaman a la Action.
- Alternativa HTTP interno ya: descartada (pantallas 7/8).

### D7 — Inventory lee Catalog

- Lee Product (`stock_management`, unidades) y Unit.
- module-map: Inventory → Catalog deja de ser «sin
  lectura».

## Risks / Trade-offs

- [Saldo de almacén vs hueco] → 7 suma líneas del hueco;
  no se guarda segundo result.
- [Concurrencia] → lock store al apuntar.
- [Tipo `TA` sembrado sin poder usarlo] → el catálogo
  existe; apuntar `x` espera a la 8.

## Migration Plan

- Migraciones nuevas. Rollback = drop `stocks` y
  `stock_movements` + revertir menú.
- Sin `migrate:fresh`. Seeder de tipos, no wipe.

## Open Questions

Ninguna. Status/borrado, slug, decimales y unidad base
quedan cerrados en D2–D5. Luis revisa antes de apply.
