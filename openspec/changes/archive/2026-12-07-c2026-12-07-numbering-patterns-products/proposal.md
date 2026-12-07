# Proposal

## Why

El catálogo aún no tiene referencia de artículo (`ref`) ni patrones por
empresa; v1 lo resuelve con N tablas `*Patterns` + `serialize()` +
`count()` racey. Antes de producto↔cliente hace falta numeración limpia:
motor transversal (JSON + `NumberingService`) consumido primero por
productos («actuar local, pensar global»).

## What Changes

- Entidad transversal **`NumberingPattern`** (`numbering_patterns`):
  Company + `doc_type` + segmentos JSON (R-BD-04); sin tablas gemelas v1.
- Ampliar **`NumberingService`** / `document_numbers`: siguiente número
  con FOR UPDATE por patrón (R-BD-05); deja de ser stub `DOC-n` cuando
  hay patrón. **BREAKING** del unique actual `(company_id, doc_type)` →
  clave por patrón (+ period nullable para docs futuros).
- Fase local **productos**: CRUD Functionality `product-patterns`
  («Artículos patrones») bajo Module `products`; menú Catálogo; rutas
  `/admin/products/patterns*`; ≥1 segmento `digits` obligatorio;
  segmentos inmutables tras alta.
- En **`Product`**: `ref`, `manual_ref`, FK al patrón; asignación de
  `ref` solo en Edit si vacía; `ref` inmutable después.
- Docs: Catalog.md, glosario (`ref` / `manual_ref` / Functionality);
  module-map si hace falta anotar la entidad en Admin.
- **No** patrones de presupuesto/pedido/albarán/factura; **no** `|serie|`;
  **no** preferencia por usuario; **no** asignación en Create; **no**
  migración masiva v1.

## Capabilities

### New Capabilities

- `numbering-patterns`: patrón de numeración por company + `doc_type`,
  segmentos JSON, emisión vía `NumberingService` / contador bloqueado
  (cimiento reutilizable por otros documentos).
- `catalogue-product-patterns`: CRUD Inertia de patrones con
  `doc_type=product`, Functionality `product-patterns`, menú y permisos
  bajo Catálogo.

### Modified Capabilities

- `catalogue-products`: campos `ref` / `manual_ref` / FK patrón;
  asignación solo en Edit.
- `catalogue-module`: Functionality `product-patterns` + ítem de menú
  «Artículos patrones» + permisos Spatie.
- `tenancy-support-kernel`: contrato de `NumberingService` deja de ser
  solo placeholder `DOC-{n}` cuando aplica un `NumberingPattern`.

## Impact

- Dominio **Admin**: modelo `NumberingPattern`, servicio, migración
  `numbering_patterns` + alter `document_numbers`.
- Dominio **Catalog**: FK/campos en `products`; controllers/páginas
  patrones filtrados a producto; Edit Product (selector patrón /
  `manual_ref` / `ref` RO).
- `RealignMenuCatalog` / seed permisos; Policy + R-TEN-05 + V-21.
- Dependencia Catalog→Admin ya permitida (D); sin nueva arista de mapa
  salvo documentar entidad.
- E2E §4: N/A (declarar en design). Feature HTTP + concurrencia
  numeración obligatorios.

## Excepciones a standards

Ninguna.
