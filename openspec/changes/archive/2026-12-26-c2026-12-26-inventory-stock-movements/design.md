# Design

## Context

Ver proposal.md — Why. Brief:
`docs/prompts/c2026-12-26-inventory-stock-movements.md`.
Alta e histórico archivados. Hoy el CTA abre
`/admin/stocks/inventory/create`; el POST vuelve al
Index. RecordStock, TransferStock y bins JSON ya
existen.

E2E §4: **N/A**.

Huecos del brief, cerrados con Luis: buscador único
nombre/`ref`/`manual_ref`; últimos 5 de la company;
traspaso con origen = almacén elegido; `/create`
desaparece.

## Goals / Non-Goals

**Goals:**

- Puesto de movimientos estilo v1.
- Index intacto como consulta.
- Recordar contexto tras Guardar.

**Non-Goals:**

- Observaciones, documento, empleado.
- Traspaso entre celdas del mismo almacén.
- Sustituir el Index.
- Pantalla de `StockTotal`.

## Decisions

### D1 — URIs

- GET `/admin/stocks/inventory/movements`
  (`inventory.create`). Query opcional `product`,
  y tras Guardar también `store`, `movement` y
  `bin` para recordar contexto.
- GET `/admin/stocks/inventory/products/search?q=`
  JSON: productos `stock_management` de la
  company; coincide nombre, `ref` o `manual_ref`.
- GET `/admin/stocks/inventory/products/{product}/stores`
  JSON: almacenes Active con saldo del artículo
  (0 si no hay línea).
- POST `/admin/stocks/inventory` se mantiene.
- GET bins se mantiene.
- Quitar GET `/inventory/create` y la ruta
  nombrada `stocks.inventory.create`.
- Registrar `movements`, `search` y `stores`
  **antes** de `{product}/{store}`.
- Alternativa reutilizar `/create`: descartada
  (Luis: `/create` desaparece; el puesto es otra
  pantalla).

### D2 — Página del puesto

- No es `RecordEditLayout` de alta CRUD: es un
  puesto (buscador, últimos 5, tabla de
  almacenes, formulario al elegir almacén).
- CTA Index y fila visitan `movements`. Fila
  añade `?product=`.
- Tras POST: redirect a `movements` con query de
  contexto; cantidad vacía. No vuelve al Index.
- Alternativa modal: descartada (traspaso y
  saldos no caben).
- Alternativa seguir en Create: descartada
  (Luis: más directa, estilo v1).

### D3 — Buscador y carga

- Un campo. Debounce. Elegir resultado carga el
  artículo; sin botón Mostrar.
- Precarga por `?product=` si es de la company y
  tiene `stock_management`; si no, 404.
- `q` vacío → `data: []`. Mínimo 1 carácter.
  Tope 20 resultados. Producto de otra company
  no aparece.
- Unidad solo lectura, misma resolución que el
  alta actual. Search y stores son JSON
  (R-FE-03).
- Alternativa dos campos v1: descartada (Luis:
  un buscador).
- Alternativa cargar todo el catálogo en el
  Select: descartada (no escala).

### D4 — Almacenes y formulario

- Tabla (no ServerTable de Index): almacén y
  saldo del artículo. Incluye 0 y negativos.
- Elegir fila fija el almacén y muestra el form.
- Tipos Active. Celda si hay mapa (bins JSON
  actual). Sin observaciones.
- Traspaso `x`: origen = almacén elegido; pide
  destino ≠ origen y celdas si hay mapa.
- Alternativa reelegir origen: descartada
  (Luis: origen = almacén elegido).

### D5 — Últimos 5

- Últimas 5 líneas de `Stock` de la company,
  `created_at`/`id` desc. Visible sin artículo.
- Columnas mínimas: producto, tipo, cantidad con
  signo, almacén. Sin enlace obligatorio al
  histórico.
- Alternativa solo del artículo: descartada
  (Luis: como v1, company).

### D6 — Permisos

- Puesto, search, stores, bins y POST:
  `inventory.create`.
- Guest con solo `inventory.view`: Index e
  histórico; sin CTA, sin fila de movimientos,
  sin puesto.
- Super Admin: bypass de permiso; perímetro
  company intacto.

### D7 — Recordar contexto

- Query tras Guardar: product, store, movement,
  bin (si mapa).
- Cantidad no se recuerda: el form queda listo
  para otra.
- Saldos de almacén y últimos 5 se refrescan.

## Excepciones a standards

- **frontend.md §5:** el alta no es patrón
  Create/Edit (`RecordEditLayout`). Es un puesto
  (buscador + saldos + form) porque Luis pidió
  apuntar decenas de movimientos al estilo v1.
  Index sigue el patrón 1.
- **frontend.md flujo:** tras `store` no se
  redirige al Index ni a un Edit; se permanece
  en el puesto con contexto en query.
- Playbook §5 Create/Edit no aplica a este
  puesto; reutiliza el kit de form
  (`InventoryMovementForm` adaptado) y
  form-layout-polish en el formulario.

## Risks / Trade-offs

- [Ruta `{product}`] → `movements` y `products`
  registradas antes.
- [Tests de `/create`] → actualizar a
  `movements`; `/create` deja de existir.
- [POST y contexto] → redirect con query; si
  falta query, el puesto abre coherente con lo
  que haya.

## Migration Plan

- Sin migración de esquema. Rollback = volver a
  `/create` y al redirect del Index.
- Sin `migrate:fresh`.

## Open Questions

Ninguna. URI, buscador, últimos 5, origen del
traspaso y baja de `/create` quedan cerrados.
Luis revisa D1–D7 antes de apply.
