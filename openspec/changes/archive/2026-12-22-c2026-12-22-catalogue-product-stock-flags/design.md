# Design

## Context

Ver proposal.md — Why. Brief:
`docs/prompts/c2026-12-22-catalogue-product-stock-flags.md`.
Ficha: `docs/modules/Catalog.md`. Product ya existe: Create
nombre+tipo; Edit tabs; tipo inmutable. v1: `stock_management` y
`batch` default 0; stock solo en ficha física; lotes comentado en
UI; toggle stock solo Super Admin (no se porta). Specs:
`catalogue-product-stock-flags`, `catalogue-products`.

E2E §4: **N/A** (campos de ficha; no toca flujos listados).

## Goals / Non-Goals

**Goals:**

- Persistir y editar los dos flags según specs.
- Normalizar en servidor: servicio → ambos false; sin stock →
  `batch_management` false.
- Create intacto (nombre+tipo).

**Non-Goals:**

- Index/filtros de productos.
- Kardex, CRUD Batch, Functionality Batch, `batch.create`.
- Permisos de stock separados de `catalogue.*` (aplazado).
- Candados por movimientos; lote único oculto.
- Reabrir Stores, pricing, Premium, Mis CC.

## Decisions

### D1 — Schema y naming

- Columnas en `products`: `stock_management` boolean default false,
  `batch_management` boolean default false. Casts boolean. Fillable
  en update; Create las fuerza a false aunque el payload las traiga.
- Naming lotes: `batch_management` (Luis). No `batch` (v1) ni
  `lot_management`.
- Alternativa tabla Inventory aparte: descartada (brief: flags en
  `products`).
- Migración forward `add_*_to_products`; productos existentes
  quedan false/false. Sin `migrate:fresh`.

### D2 — Normalización en Actions

- `CreateProduct`: unset flags del payload; persistir ambos false.
- `UpdateProduct`: si `type === service`, ambos false (payload
  ignorado). Si physical y `stock_management` false (o ausente y
  persistido false), `batch_management` = false. Si physical y
  stock true, persistir `batch_management` del request (boolean).
- Toggle Index / bulk-status / units / prices SHALL NOT tocar
  estos flags.
- Alternativa 422 si servicio envía true: descartada (ocultos en
  UI; servidor deja false, como tipo inmutable ignorado).
- Alternativa 422 si lotes true sin stock: descartada (brief:
  persistir false).

### D3 — HTTP y authz

- Mismo `PUT /admin/products/{product}` y `catalogue.update`.
- `StoreProductRequest`: flags `prohibited` o ausentes; Create no
  los acepta como input de negocio.
- `UpdateProductRequest`: boolean sometimes; Policy update.
- Sin Functionality nueva, sin menú, sin V-07.
- Alternativa Functionality stock ahora: descartada (explore:
  opción 3, separar permisos más adelante).

### D4 — UI

- `ProductForm` modo create: sin cambios de campos.
- Modo edit: Switch (kit Form) `stock_management` solo si
  `product.type === physical`. Switch `batch_management` solo si
  physical y stock true. Al apagar stock, UI oculta lotes y envía
  false.
- HelpTip scope `products`. i18n es/en/ca.
- Props Edit: incluir ambos flags en el ProductRow.
- Index: sin columnas ni filtros nuevos.

### D5 — Docs y vinculaciones

- Glosario, Catalog.md, module-map, capabilities-map: en propose.
- V-01 No (no mueve stock). V-07 No. V-21: rutas Product ya
  cubiertas; no hay URI nueva.
- R-TEN-05: test update flags cross-company.
- Inventory leerá flags en changes posteriores (mapa Inventory →
  Catalog = D ya existe).

### D6 — v1 no portado

- Candado Super Admin del toggle stock.
- Columna `batch` (se usa `batch_management`).
- Checkbox lotes comentado: en v2 sí se muestra si hay stock.

### Excepciones a standards

Ninguna.

## Risks / Trade-offs

- [Payload manipulado en servicio] → Mitigation: Action fuerza
  false; test Feature.
- [Apagar stock deja lotes true] → Mitigation: normalizar false;
  test.
- [Permisos catalogue vs stock] → Mitigation: aplazado por Luis;
  no bloquear este corte.
- [Futuro lote oculto] → Mitigation: NonGoal; no crear Lot ahora.

## Migration Plan

1. Docs (ficha, glossary, map) — en propose.
2. Migración columnas + modelo/factory.
3. Actions + requests + props Edit.
4. UI Edit General + i18n.
5. Tests. Rollback: drop columnas. Sin wipe de BD local.

## Open Questions

Ninguna bloqueante. Copy i18n fino lo fija 20 con form kit.
Permisos de stock/Batch: change futuro.
