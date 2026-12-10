# Design

## Context

Ver proposal.md — Why. v1 `tariffs`: name, slug, description,
company_id, discount (UI v1 decía margen), status. v2 corrige la
semántica a **descuento sobre PVP**. Module `products` Optional ya
agrupa Catálogo. Glosario hoy mapea Tarifa→`Rate` (incorrecto frente a
esta decisión).

## Goals / Non-Goals

**Goals:**

- Maestro `tariffs`/`Tariff`; CRUD + menú; `discount_rate`; tenant;
  glosario/docs.

**Non-Goals:**

- Asignación a CustomerProvider / Worksite; exclusiones de producto;
  maestro márgenes; tocar motor F1–F4 / rates embebidos en CP;
  tipologías A/B/C.

## Decisions

### D1 — Naming

- Tabla `tariffs`, modelo `Tariff`, Functionality slug `tariffs`,
  rutas `admin.products.tariffs.*`, UI «Tarifas».
- Columna `%`: `discount_rate` `decimal(…,4)` (alineado a
  `margin_rate` en CP), rango validación `[0, 100]`.
- Label i18n: **Descuento**. ≠ `ExchangeRate`.

### D2 — Schema y dominio

- Dominio `Catalog` (como Family/Tag).
- `BelongsToCompany` + Auditable + SoftDeletes.
- `name` required string; `slug` UniqueSlug por company (filas vivas;
  soft-deleted puede reusar slug — patrón Family/Tag).
- Slug: generado en create; **inmutable** en update (patrón Family).
- `description` nullable text.
- `status` enum Active/Inactive; **default Active** al crear (listas
  para asignar en changes futuros; distinto del Inactive default de
  Family).
- Sin `created_by` FK suelta: Auditable del proyecto.

### D3 — Rutas y menú

- Prefijo `/admin/products/tariffs` (R-URL-01 vía prefix admin).
- Middleware Module `products` + Policy `tariffs.*`.
- Menú Catálogo, orden: Artículos → Familias → Categorías → Etiquetas
  → **Tarifas** → Artículos patrones.
- Seeder Functionality + permisos auto + matriz manager/guest view.

### D4 — UI

- Index ServerTable: name, discount_rate, status (+ filters).
- Create/Edit: name, discount_rate, description, status (Edit);
  Create no pide slug.
- Form kit / HelpTip scope `tariffs`.

### D5 — Vinculaciones / E2E

- V-07/V-08 sí (Functionality + menú + permisos).
- V-20 Auditable sí.
- R-TEN-05 test obligatorio.
- E2E N/A.
- Actualizar `docs/standards/glossary.md`, `docs/modules/Catalog.md`,
  `module-map` si lista entidades Catalog.

### Excepciones a standards

Ninguna. (Corrección de glosario es alineación, no excepción.)

## Risks / Trade-offs

- [F1 embebido vs Tariff] Coexistencia temporal de rates en CP y
  maestro Tariff → Mitigation: NonGoal; roadmap documenta bridge
  futuro.
- [Slug inmutable] Renombrar no cambia slug → Mitigation: patrón
  Family; aceptable.

## Migration Plan

Migración `tariffs` + seeder Functionality. Sin datos v1 automáticos.

## Open Questions

Ninguna bloqueante.
