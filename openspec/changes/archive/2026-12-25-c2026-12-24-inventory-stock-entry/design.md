# Design

## Context

Ver proposal.md — Why. Brief:
`docs/prompts/c2026-12-24-inventory-stock-entry.md`.
Oleada 7 archivada. `RecordStock` apunta `s`/`r`/`y` y
rechaza `x`. Inventario Index es solo consulta.
`StockBalance` suma celdas por el signo del tipo;
`x` hoy no entra en esa suma.

E2E §4: **N/A**.

Boost MCP no disponible: se reutilizan RecordStock,
StockBalance, RecordEditLayout y ViewActionBar.

Huecos del brief, cerrados aquí: modal vs página;
URI del POST; unidad en el formulario; negativo en
origen de traspaso (la 6 ya permitió negativo).

## Goals / Non-Goals

**Goals:**

- Alta manual en Inventario.
- Traspaso entre almacenes distintos.
- `StockTotal` al apuntar.
- Saldo de celda correcto tras `x`.

**Non-Goals:**

- Histórico, observaciones, lotes, canvas.
- Traspaso entre celdas del mismo almacén.
- Pantalla de `StockTotal`.
- Mover el formulario fuera de Inventario.

## Decisions

### D1 — Página Create, no modal

- CTA arriba en el Index (`ViewActionBar`). Abre
  `/admin/stocks/inventory/create` (`RecordEditLayout`).
- Alternativa modal: descartada (traspaso pide origen,
  destino y dos celdas; el canon de alta es página).

### D2 — URIs

- GET `/admin/stocks/inventory/create` (`inventory.create`).
- POST `/admin/stocks/inventory`.
- GET `/admin/stocks/inventory/stores/{store}/bins`:
  celdas Active de ese almacén de la company de sesión.
- Registrar `create` y `bins` **antes** de
  `{product}/{store}`.
- Tras guardar: redirect al Index de Inventario (no hay
  Edit de línea; excepción al patrón Create→Edit).
- Alternativa POST nested `/inventory/movements`:
  descartada (Functionality `inventory`).

### D3 — Formulario y unidad

- Campos: producto, tipo, cantidad; si no es `x`:
  almacén y celda si hay mapa; si es `x`: origen,
  destino, y celda de cada almacén con mapa.
- Productos: company de sesión, `stock_management`,
  no eliminados. Tipos: Active. Almacenes: Active.
- Unidad: solo lectura, misma resolución que el kardex
  (base del producto o Unit global por defecto). No
  se elige en el form.
- Cantidad > 0, decimal 3. Sin observaciones.
- Alternativa ocultar unidad: descartada (el Index ya
  muestra unidad y la cantidad se interpreta en ella).

### D4 — Operación efectiva en la línea

- Columna `operation` en `stocks`: `s` o `r`.
- `s`/`y` → `s`; `r` → `r`; traspaso origen → `r`;
  destino → `s`. El tipo sigue siendo el elegido
  (`TA` en ambas líneas del traspaso).
- Backfill: líneas actuales según el signo del tipo
  (`s`/`y`→`s`, `r`→`r`).
- `StockBalance` suma por `operation`, no por el
  signo del tipo (si no, `x` no mueve el saldo de
  celda).
- Alternativa columna v1 `operation` con más valores:
  descartada (este corte solo necesita suma/resta).
- Alternativa inferir origen/destino: descartada
  (la línea no guarda el otro almacén).

### D5 — Actions

- `RecordStock` sigue para `s`/`r`/`y` y sigue
  rechazando `x`. El HTTP de `x` usa `TransferStock`.
- `TransferStock`: una transacción; lock de ambos
  almacenes por `id` ascendente; línea origen resta;
  línea destino suma; mismas reglas de mapa, Inactive
  y `stock_management`. Origen y destino distintos.
- Negativo en origen: permitido (kardex oleada 6).
- Ambos actualizan `StockTotal`.
- Alternativa un solo Action con payload dual:
  descartada (payload distinto; `RecordStock` ya
  existe).

### D6 — StockTotal

- Tabla `stock_totals`: `company_id`, `product_id`,
  `store_id`, `total` decimal(20,3), Auditable.
- Unique `(company_id, product_id, store_id)`.
- `total` = `result` de la última línea de ese
  producto y almacén. Fila a 0 se conserva; el Index
  sigue ocultando saldo 0.
- Sin soft delete (consolidado in-place; unique).
  Excepción a R-BD-03, documentada abajo.
- Backfill desde el último `result` ya persistido.
- El Index de existencias sigue leyendo el último
  `result`; tests de cuadre `StockTotal` = `result`.
- Sin pantalla.
- Alternativa soft delete v1: descartada (unique +
  upsert).

### D7 — Permisos

- Policy `create` → `inventory.create`.
- Manager: sync de los 5. Guest: solo `inventory.view`
  (sin CTA ni POST).
- Super Admin: bypass de permiso; perímetro company
  intacto.

## Excepciones a standards

- `stocks.operation`: no estaba en el kardex de la 6;
  hace falta para el saldo de celda con signo `x`.
- `stock_totals` sin soft delete (R-BD-03): consolidado
  unique por producto+almacén, se actualiza in-place.
- Tras POST: redirect al Index, no a un Edit (la línea
  no se edita).

## Risks / Trade-offs

- [Saldo de celda con `x`] → `operation` + backfill +
  tests de traspaso.
- [Deadlock de dos almacenes] → lock por `id` asc.
- [StockTotal vs result] → misma transacción; cuadre.
- [Ruta `{product}/{store}`] → `create` registrada
  antes.

## Migration Plan

- Migración `operation` + backfill; crear
  `stock_totals` + backfill. Rollback = revertir
  columnas/tabla y UI. Sin `migrate:fresh`.

## Open Questions

Ninguna. Página, URI, unidad y negativo de origen
quedan cerrados en D1–D5. Luis revisa antes de apply.
