# Design

## Context

Fases 1–2 archivadas: `CustomerProvider` (modalidad/valores) +
`Worksite` (overrides unset/sustitución) + helper
`ResolveEffectiveCustomerPricing` (solo ficha). Capa 0
`ProductPrice` = PVP/coste. Brief:
`docs/prompts/c2026-12-07-pricing-agreed-prices.md`.

## Goals / Non-Goals

**Goals:**
- Persistencia del precio pactado (importe fijo) con arquitectura A.
- Lookup por (customer_provider, product, worksite?).
- R-TEN-05 sin columna `provider_id` en la fila.
- Tests acumulativos F1+F2+F3; docs roadmap.

**Non-Goals:**
- UI CRUD en ficha cliente/producto.
- Motor de precio de partida completo (F4).
- Pedidos / snapshot (F5).
- Mutar semántica de tarifas F1/F2 ni Capa 0 (salvo leer PVP vigente).

## Decisions

### D1 — Nombre canónico

- Modelo: `CustomerProductPrice`
- Tabla: `customer_product_prices`
- Glosario: Precio pactado → `CustomerProductPrice` (UI i18n
  “precio pactado”); ≠ `ProductPrice` (histórico PVP).

Referencia v1 `customer_products`: solo semántica
(product/customer/cc/price), no stack.

### D2 — Esquema (arquitectura A)

| Columna | Notas |
|---|---|
| `customer_provider_id` | FK required → `customer_providers` |
| `product_id` | FK required → `products` |
| `worksite_id` | FK nullable → `worksites`; null = nivel cliente |
| `price` | `decimal(20,3)` (alineado a venta base ProductPrice) |
| softDeletes | Sí |
| Auditable | Sí (V-20) |

**Sin** `provider_id`, **sin** `currency_id` / `pricing_mode` /
rates.

Constraints de integridad en Action/Request (y DB donde aplique):

- Si `worksite_id` no null → el Worksite pertenece al mismo
  `customer_provider_id`.
- Unicidad de alcance: un solo pactado activo por
  `(customer_provider_id, product_id, worksite_id)` incluyendo el
  caso `worksite_id` null (MySQL permite varios NULL en UNIQUE →
  **enforce en Action** + índice unique parcial o columna generada
  si 20 puede; mínimo: validación + test).

### D3 — Tenancy (excepción R-TEN-02)

No usar `BelongsToCompany` con columna propia.

Scope de tenant: consultas ancladas a
`customer_providers.provider_id = CurrentCompany` (p. ej.
`whereHas('customerProvider', …)` o scope `forCurrentProvider()`).
Tests R-TEN-05: CP de otro provider → no ver/mutar filas.

Crear/actualizar: el Action toma un `CustomerProvider` ya del
tenant; no acepta `provider_id` suelto.

### D4 — Moneda

Al interpretar un pactado, la moneda es la de
`Product::currentPrice()` / `ProductPrice` vigente (`currency_id`
nullable del PVP). No se persiste en la fila.

### D5 — Lookup (F3) vs motor (F4)

Helper `LookupCustomerProductPrice` (nombre final libre si 20
alinea):

- Entrada: `CustomerProvider`, `Product`, `?Worksite`
- Salida: `CustomerProductPrice|null` (o DTO con `price` + source
  `worksite`|`customer`)
- Orden: (1) fila con ese `worksite_id` si se pasó obra; (2) si no
  hay, fila con `worksite_id` null; (3) null → no hay pactado

**No** combina PVP ni F1/F2. Documentar que F4 orquestará:
pactado (si hay) pisa ficha; si no, `ResolveEffectiveCustomerPricing`
+ PVP.

### D6 — Superficie HTTP / vinculaciones

Sin UI → **sin** Functionality nueva, **sin** menú (V-07/V-08 = no),
**sin** rutas Inertia de CRUD pactado en este change.

Actions mutadoras (`Create` / `Update` / `Delete` o upsert) + factory
+ tests Feature/Unit. Cuando llegue UI, change posterior añade
permisos/rutas bajo `/admin/...` (R-URL-01).

| V | ¿Sí? | Nota |
|---|---|---|
| V-07 | No | sin HTTP Functionality |
| V-08 | No | sin menú |
| V-20 | Sí | Auditable |
| Resto | No | |
| E2E §4 | N/A | |

### D7 — Docs

Actualizar `Admin.md`, `Catalog.md` roadmap (F3 persistencia/lookup),
`module-map.md`, tip en `glossary.md`.

## Risks / Trade-offs

- [Sin BelongsToCompany] → riesgo de olvidar el scope en una query;
  mitigar con scope nombrado obligatorio en el modelo + test R-TEN-05.
- [Unique con NULL] → enforce en Action + test; valorar generated
  column en implementación si MySQL del entorno lo permite limpio.
- [Sin UI] → Actions solo ejercitadas por tests hasta el change de
  pantallas; aceptado por Luis.

## Migration Plan

1. Migración `customer_product_prices`.
2. Modelo + factory + Actions + Lookup + tests F1+F2+F3.
3. Docs/glosario/module-map.
4. Sin seed de Functionality.

## Open Questions

Ninguna bloqueante. Unique-NULL: 20 elige índice generado vs solo
validación Action documentando el trade-off en el PR si hace falta.
