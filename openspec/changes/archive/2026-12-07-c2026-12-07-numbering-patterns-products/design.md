# Design

## Context

`NumberingService` + `document_numbers` existen como stub (`DOC-n`, unique
`(company_id, doc_type)`). Catalog tiene Product sin `ref`. v1:
`product_patterns` + ~14 `*Patterns` con `serialize()`. Brief:
`docs/prompts/c2026-12-07-numbering-patterns-products.md`. See proposal — Why.

## Goals / Non-Goals

**Goals:**
- Schema transversal `numbering_patterns` + contador por patrón.
- CRUD producto (`doc_type=product`) + enganche Edit Product.
- Contrato de servicio listo para otros `doc_type` sin N tablas.

**Non-Goals (design):**
- UI/API de otros `doc_type`; `|serie|`; preferencia usuario;
  `yearly_reset` operativo en producto (columna/campo reservado OK).

## Decisions

### D1 — Una tabla `numbering_patterns` (no N tablas v1)

| Columna | Tipo | Nota |
|---|---|---|
| `company_id` | FK | `BelongsToCompany` |
| `doc_type` | `string(32)` | p. ej. `product`; enum PHP `NumberingDocType` |
| `name` | string | |
| `slug` | string | único por company+doc_type (activos) |
| `segments` | JSON | cast array; ver D2 |
| `yearly_reset` | bool default false | reservado docs; productos = false |
| `is_default` | bool | ≤1 true por (company, doc_type) Active |
| `status` | string | `active`\|`inactive` enum PHP |
| softDeletes + Auditable | | |

- Dominio: **`App\Domains\Admin`** (module-map: numeración en Admin).
- Alternativa descartada: tabla `product_patterns` + otras después.
- Alternativa descartada: `serialize()` (R-BD-04).

### D2 — Schema de segmentos

```json
[
  { "type": "text", "value": "ART-" },
  { "type": "year" },
  { "type": "digits", "width": 5 }
]
```

- Tipos en fase producto: `text`, `digits`, `year`.
- Validación Create: ≥1 `digits` con `width` 1..20; `text.value` no vacío
  si type=text.
- Tipos futuros (`serie`, …) no en UI producto; servicio puede ignorar /
  rechazar desconocidos de forma explícita.
- Inmutables tras create (Update Request no acepta `segments`).

### D3 — `document_numbers` por patrón

**BREAKING** (tabla infra vacía / stub):

| Antes | Después |
|---|---|
| unique `(company_id, doc_type)` | unique `(company_id, doc_type, pattern_id, period)` |
| sin `pattern_id` | `pattern_id` FK → `numbering_patterns` |
| | `period` string nullable (null = sin reinicio; futuro `2026`) |

- `NumberingService::next(docType, ?patternId, ?context)`:
  1. Resolver patrón (id → default Active → error si ninguno).
  2. Validar company + doc_type + Active.
  3. FOR UPDATE fila contador; insert last=1 o increment.
  4. Render segmentos → `DocumentNumber` (+ `patternId` en VO si hace falta).
- Compat: llamadas sin patrón al stub solo si no hay patrón (tests
  kernel legacy); productos siempre pasan patrón.
- Alternativa descartada: `count(products)` como v1.

### D4 — Product: `ref` / `manual_ref` / FK

| Campo | Nota |
|---|---|
| `ref` | nullable string; unique `(company_id, ref)` where not null / not deleted |
| `manual_ref` | nullable string; editable siempre |
| `numbering_pattern_id` | nullable FK `numbering_patterns`; set al asignar |

- Asignación **solo Edit** si `ref` null + `numbering_pattern_id` en
  request → Action llama `NumberingService` en la misma transacción.
- Con `ref` set: UI RO; Update ignora intentos de regenerar.
- Create: sin campos de numeración (solo nombre+tipo como hoy).
- Glosario: Referencia (`ref`), Referencia manual (`manual_ref`),
  Functionality `product-patterns`.

### D5 — Auth, rutas, menú

- Functionality `product-patterns` bajo Module `products` vía
  `RealignMenuCatalog` / CreateFunctionality (5 permisos + access).
- Rutas Catalog (prefijo admin en `bootstrap/app.php`):
  - `GET/POST /admin/products/patterns` …
  - `GET/PUT/DELETE /admin/products/patterns/{pattern}`
  - `GET …/table`, status toggle si aplica
- Policy propia `NumberingPatternPolicy` (o scoped) + perímetro company;
  CRUD producto filtra `doc_type=product`.
- Menú: Catálogo → Artículos patrones; href `/admin/products/patterns`.
- Roles seed: manager CRUD; guest view (como tags/families).
- Enganche Product Edit: `catalogue.update` (elegir patrón / manual_ref).

### D6 — UI

- Index ServerTable: name, preview patrón, status, fechas, acciones.
- Create: nombre, status, ndigits/width, builder segmentos (+/−/orden),
  preview live (`00001` / `ART-00001`).
- Edit: nombre, status, is_default; segmentos RO + preview.
- Product Edit/General: `manual_ref`; si sin `ref` → Select patrones
  Active; si con `ref` → badge/texto RO.
- i18n es/en; form-layout-polish en forms.

### D7 — Vinculaciones (§6)

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-01..V-03 | No | |
| V-04 | Sí | Este change *es* numeración |
| V-05..V-06 | No | |
| V-07 | Sí | `product-patterns.*` |
| V-08 | Sí | Menú Artículos patrones |
| V-09 | No nuevo | Module `products` ya existe |
| V-10..V-19 | No | V-15 migración v1 = no |
| V-20 | Sí | NumberingPattern Auditable |
| V-21 | Sí | rutas `/admin/products/patterns*` |
| E2E §4 | **N/A** | Feature HTTP basta |

### D8 — Docs / mapa

- Actualizar `docs/modules/Catalog.md` (alcance ref + Functionality;
  checklist V-04/V-07/V-08).
- Glosario: filas `ref`, `manual_ref`, menú Module Products.
- `module-map.md`: anotar `NumberingPattern` en Admin Shared (sin arista
  nueva Catalog→Admin).

## Risks / Trade-offs

- [Unique `document_numbers` breaking] → migración altera unique; stub
  tests kernel a actualizar.
- [Ref unique vs soft-delete] → unique parcial / scope withoutTrashed;
  documentar en Action.
- [Patrón borrado con productos] → soft delete; FK restrict o nullOnDelete
  meditado (preferir restrict si hay productos con esa FK).
- [Year en productos] → permitido en segmentos; period del contador sigue
  null (year es literal en formatted, no reinicia secuencia) — explícito
  para no confundir con `yearly_reset` de facturas.
- [Preview ≠ emisión] → preview usa secuencia 1 ficticia; emisión usa
  contador real.

## Migration Plan

1. Create `numbering_patterns`.
2. Alter `document_numbers` (pattern_id, period, nuevo unique).
3. Alter `products` (ref, manual_ref, numbering_pattern_id).
4. Realign menú/permisos.
5. Sin backfill v1.
Rollback: reverse migrations + revert UI/menu.

## Open Questions

Ninguna bloqueante. Detalle i18n labels y orden exacto de columnas
ServerTable lo fija apply con criterio de siblings (tags/families).
