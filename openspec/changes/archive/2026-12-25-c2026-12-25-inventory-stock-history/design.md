# Design

## Context

Ver proposal.md — Why. Brief:
`docs/prompts/c2026-12-25-inventory-stock-history.md`.
Alta archivada. Index oculta saldo 0. Guest solo
Index. Kardex sin UI de listado.

E2E §4: **N/A**.

Huecos del brief, cerrados aquí: URI; permiso guest;
orden; filtro producto; celda vacía sin mapa.

## Goals / Non-Goals

**Goals:**

- Histórico del producto (todos los almacenes).
- Index con saldo 0 si hubo movimientos.
- Guest ve el histórico.

**Non-Goals:**

- Listado de empresa, usuario, documento.
- Cambiar el detalle de celdas.
- Pantalla de `StockTotal`.

## Decisions

### D1 — URIs

- GET `/admin/stocks/inventory/{product}/history`
- GET `/admin/stocks/inventory/{product}/history/table`
- Registrar **antes** de `{product}/{store}`.
- Producto de otra company: 404. Sin líneas: la
  página abre vacía (el CTA solo sale si hay fila
  en el Index).
- Alternativa `{product}/{store}/history`:
  descartada (Luis: todos los almacenes).

### D2 — Permiso

- Histórico: `inventory.view` (Policy `viewAny`).
- Guest seed ya tiene `inventory.view`. Así ve
  histórico y sigue sin detalle de celdas
  (`viewAny`).
- Index: la columna Acciones se muestra también
  al guest (hoy solo si `viewAny`). CTA ver
  detalle sigue exigiendo `viewAny`.
- Alternativa histórico con `viewAny`:
  descartada (Luis: guest lo ve).
- Alternativa dar `viewAny` al guest:
  descartada (reabriría el detalle de celdas).

### D3 — Index incluye saldo 0

- `indexQuery` deja de filtrar `result != 0`.
  Sigue listando la última línea de cada
  producto+almacén con movimientos.
- Show de una fila a 0: permitido si existe
  última línea (ya es así por URL).
- Tab Existencias del almacén sigue ocultando 0
  (no debatido; este corte es Inventario).
- Alternativa solo histórico sin mostrar 0:
  descartada (Luis: mostrarlo).

### D4 — Columnas, signo y orden

- Fecha = `created_at` (la línea no tiene
  columna `date` propia).
- Cantidad: `operation` `r` → negativa; `s` →
  positiva. Traspaso: origen −, destino +.
- Saldo = `result` de esa línea.
- Celda = código; vacía si `store_bin_id` null.
- Sin `created_by`.
- Orden por defecto: `created_at` desc, `id` desc
  (v1: fecha/creación descendente).
- Tipo: nombre del movimiento.
- Alternativa orden por almacén: descartada
  (kardex cronológico).

### D5 — Filtros

- Intervalo de fecha: header filter `date` /
  `date_between` sobre `created_at`.
- Almacén, tipo, celda: filtros de columna.
- Producto: ancla de la pantalla (cabecera), no
  filtro de tabla. El brief lo listó; en una
  página ya de un producto el filtro no aporta.
- Alternativa listado de empresa con filtro
  producto: descartada (NonGoal).

### D6 — UI

- ServerTable. Página de solo lectura.
- Sin form-layout-polish (no hay form).
- i18n es/en/ca. CTA Acciones distinto del ojo
  de detalle.

## Risks / Trade-offs

- [Guest y Acciones] → Index pinta Acciones con
  `view`; detalle sigue `viewAny`.
- [Ruta `{product}/{store}`] → `history`
  registrada antes.
- [Tests Index oculta 0] → actualizar el
  Feature de existencias.

## Migration Plan

- Sin migración de esquema. Rollback = quitar
  rutas y UI; Index vuelve a ocultar 0.
- Sin `migrate:fresh`.

## Open Questions

Ninguna. URI, permiso, orden, filtro producto y
celda vacía quedan cerrados en D1–D5. Luis
revisa antes de apply.
