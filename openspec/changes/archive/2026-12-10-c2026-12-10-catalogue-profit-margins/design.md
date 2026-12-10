# Design

## Context

See `proposal.md` — Why. Espejo del change archivado
`catalogue-tariffs`. v1 no tenía tabla de márgenes (solo `tariffs`
mal etiquetado). Module `products` Optional ya agrupa Catálogo.
Brief: solo maestro; label UI «Márgenes de beneficio».

## Goals / Non-Goals

**Goals:** maestro `profit_margins` / `ProfitMargin`; CRUD + menú;
`margin_rate`; tenant; glosario/docs; ampliar catalogue-module.

**Non-Goals:** asignación CP/CC; tocar F1–F4 / rates en CP; tipologías;
productos excluidos; ficha de módulo nueva; E2E §4.

**Excepciones a standards:** ninguna.

## Decisions

### D1 — Naming

- Modelo `ProfitMargin`, tabla `profit_margins`, Functionality slug
  `profit-margins` (kebab, como `product-patterns`), permisos
  `profit-margins.*`, rutas `admin.products.profit-margins.*`, URI
  `/admin/products/profit-margins`.
- Columna `%`: `margin_rate` `decimal(…,4)` (alineado a CP y a
  `discount_rate` de Tariff), rango `[0, 100]`.
- UI menú: **Márgenes de beneficio**. Label del campo %: margen de
  beneficio (i18n), **≠** «Descuento» de Tarifas.
- Alternativas descartadas: `Margin`/`margins` (colisión con margen
  de pedido); `profit_margins` como slug de Functionality (el proyecto
  usa kebab en multi-palabra).

### D2 — Schema y dominio

- Dominio `Catalog` (clon estructural de `Tariff`).
- `BelongsToCompany` + Auditable + SoftDeletes.
- `name` required; `slug` UniqueSlug por company (filas vivas);
  generado en create; **inmutable** en update.
- `description` nullable text.
- `status` Active/Inactive; **default Active** al crear (como Tariff).
- HelpTip form scope `profit-margins` (o `profit_margins` si Field
  exige underscore — preferir el mismo string que Functionality slug
  salvo convención Field existente; 20 alinea con Tariff/`tariffs`).

### D3 — Rutas y menú

- Prefijo `/admin/products/profit-margins` (R-URL-01).
- Middleware Module `products` + Policy `profit-margins.*`.
- Menú Catálogo, orden: … → Etiquetas → Tarifas → **Márgenes de
  beneficio** → Artículos patrones.
- Seeder Functionality + permisos + matriz manager/guest view
  (mismo patrón que tariffs).
- Matriz V-21 / module access test espejo `TariffsModuleAccessTest`.

### D4 — UI

- Index ServerTable: name, margin_rate, status (+ filters; status
  select).
- Create/Edit: name, margin_rate, description, status (Edit);
  Create no pide slug.
- Form kit / HelpTip scope alineado a D2.

### D5 — Vinculaciones / docs

- V-07/V-08 sí; V-20 Auditable sí; resto V-* no.
- R-TEN-05 obligatorio.
- E2E N/A.
- Actualizar `glossary.md`, `docs/modules/Catalog.md`,
  `module-map` si lista entidades; nota asignación = futuro.

## Risks / Trade-offs

| Riesgo | Mitigación |
|--------|------------|
| Confusión Tariff vs ProfitMargin | Labels distintos; docs glosario |
| Confusión con `margin_rate` escalar CP | NonGoal; roadmap FK futuro |
| Slug Functionality con guión | Igual que product-patterns |

## Migration Plan

Migración `profit_margins` + seeder Functionality. Sin datos v1.
Rollback = revert migración + seeder.

## Open Questions

Ninguna.
