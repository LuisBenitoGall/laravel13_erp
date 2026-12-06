# Design

## Context

Product Catalog operativo (tabs General / Imágenes / Documentos /
Unidades). Visión §2.6 y v1 `product_prices` = espíritu histórico, no
esquema a clonar. See proposal — Why. Brief: solo Capa 0.

## Goals / Non-Goals

**Goals:**
- Tabla versionada tenant-safe; vigente única; UI tab Precios.
- Gancho limpio para Capa 1/2 sin columnas `sale_rate_1..5`.

**Non-Goals:**
- `pricing_mode`, tarifas, overrides, resolver venta, costes desde
  compras.

## Decisions

### D1 — Entidad `ProductPrice` / `product_prices`

| Columna | Tipo | Nota |
|---|---|---|
| `company_id` | FK | BelongsToCompany; índice `(company_id, product_id, …)` |
| `product_id` | FK | mismo company |
| `reference_cost` | `decimal(20,4)` | coste de referencia (editable) |
| `base_sale_price` | `decimal(20,3)` | venta base / lista |
| `status` | string enum | `current` \| `superseded` |
| timestamps + softDeletes | | Auditable |

- Casts `decimal:4` / `decimal:3` + enum PHP `ProductPriceStatus`.
- Alternativa descartada: campos en `products` (sin histórico).
- Alternativa descartada: clonar `sale_rate_1..5` (Capa 2).

### D2 — Vigencia en Action `RecordProductPrice`

```
DB::transaction:
  1. supersede current del product (status → superseded)
  2. create nueva fila status=current con importes
```

- Importes: `required`, `numeric`, `min:0` (cero permitido; negativo no).
- Sin “editar in-place” la vigente: todo guardado = nueva versión
  (histórico intocable).
- Product sin filas: primera guarda crea `current` sin supersede.

### D3 — Auth y rutas

- `PUT /products/{product}/prices` + Policy `update` del Product
  (`catalogue.update`). Sin Functionality nueva.
- Index Edit props: `current_price`, `price_history` (lista
  superseded+current orden desc).

### D4 — UI tab Precios

- Orden tabs: General → Imágenes → Documentos → Unidades → **Precios**.
- Panel: form vigente (2 inputs) + Guardar; debajo listado histórico
  (solo lectura: importes, fechas, status).
- i18n; format con `lib/format` (R-FE-04).
- `can.manage_prices` = mismo umbral update.

### D5 — Extensibilidad Capa 1/2

- No columna JSON “modo” aún.
- Comentario en docs: próximas tarifas = filas/hijas o capability
  aparte, no ensanchar `product_prices` con sale_rate_N.

### D6 — Tests

- Feature: create current; second save supersedes; R-TEN-05; 422
  negativo; 403; Edit props + tab source.
- Factory `ProductPrice`.

## Risks / Trade-offs

- [Doble current por race] → transaction + update where current.
- [Product sin precio] → UI empty state; OK hasta primer guardado.
- [Coste manual vs real] → aceptado Capa 0; compras después.

## Migration Plan

Migrate + factory. Sin backfill v1. Rollback = drop table + revert UI.

## Open Questions

Ninguna bloqueante (nombres UI i18n los fija apply con criterio 10).
