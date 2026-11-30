# Design

## Context

Ver proposal.md — Why. 3a archivado: pivote con base/coef/preferida;
columna derecha placeholder. Brief 3b: MOQ/incremento en `products`;
`units.default`; fallback UoM; CRUD Units después.

Dato real v1 en `units.json`: id=1 name «Unidad», **slug `unidad`**,
symbol `Uds` — no existe slug `uds`. Se marca esa fila como default
(equivalente funcional a lo debatido).

## Goals / Non-Goals

**Goals:** columnas Product; flag Unit; UI columna B; resolver UoM;
docs/tests.

**Non-Goals:** máximo; overrides canal; MOQ en pivote; UI Admin default;
validación pedidos/tienda.

## Decisions

### D1 — Campos en `products`

- `moq` `decimal(20,2)` NOT NULL default `1.00`
- `sale_increment` `decimal(20,2)` NOT NULL default `1.00`
- Casts `decimal:2`. Validación: numeric, `gt:0`, max razonable opcional.
- **No** en `product_unit`.

### D2 — `units.is_default`

- Columna boolean `is_default` default false (nombre PHP/BD: `is_default`
  para no chocar con palabra reservada `default` en SQL).
- Invariante aplicación: al poner true, unset del resto en transacción
  (Action `SetDefaultUnit` reusable; seeder la usa).
- Índice parcial no portable en MySQL → enforce en Action + test.
- Data: `Unit` slug `unidad` (id 1 del seed) → `is_default=true`. Si
  falta en entorno vacío, crear/asegurar Active + default.

### D3 — Resolver UoM de venta

```
ProductSaleUnit::resolve(Product): Unit
  1. preferredUnit() si existe
  2. Unit::query()->where('is_default', true)->first()
  3. si null → excepción de dominio / RuntimeException clara
     (config incompleta)
```

Exponer en Edit props opcionales (`resolved_sale_unit`) para mostrar
hint en columna B (“se interpreta en …”).

### D4 — Persistencia UI

- Extender payload del form del tab Unidades (`SyncProductUnits` +
  Request): `moq`, `sale_increment` además del sync UoM.
- Misma autorización `catalogue.update`.
- Columna derecha: Inputs number step 0.01 min > 0; quitar placeholder.

### D5 — Admin Units CRUD

- Fuera de alcance UI. Model fillable/casts + factory state `default()`
  sí. FormRequests Admin **no** exponen aún el flag (change posterior).

## Risks / Trade-offs

- [Dos defaults por race] → Mitigation: transaction + `update all false`
  then set one.
- [Productos existentes] → Migration default 1.00 en columnas nuevas.
- [Slug uds vs unidad] → Mitigation: documentado; usar `unidad` del seed.

## Migration Plan

1. Alter units + products; backfill default Unit.
2. Sync/Request/panel + resolver.
3. Specs docs Pest.

Rollback: drop columns; UI vuelve a placeholder cantidades.

## Open Questions

Ninguna bloqueante.
