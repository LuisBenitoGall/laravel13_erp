# Módulo Catalog — catálogo de productos

> Ficha playbook §1. Changes: `c2026-11-26-catalogue-product-crud`,
> `c2026-11-27-catalogue-product-images`, `c2026-11-27-catalogue-product-docs`,
> `c2026-11-27-catalogue-product-families`,
> `c2026-11-27-catalogue-product-categories`,
> `c2026-11-27-catalogue-product-tags`,
> `c2026-11-27-catalogue-product-classification`,
> `c2026-11-29-catalogue-product-units`,
> `c2026-11-30-catalogue-product-units-uom`,
> `c2026-11-30-catalogue-product-sale-quantities`,
> `c2026-11-30-catalogue-product-units-ux`,
> `c2026-12-05-catalogue-product-prices`,
> `c2026-12-05-catalogue-product-prices-ui`,
> `c2026-12-06-pricing-customer-defaults` (Fase 1 defaults en Admin).
> Dominio PHP: `App\Domains\Catalog`. Module SaaS **`products`** (Optional).
> Functionalities: **`catalogue`** (Artículos → `/products`), **`families`**
> (Familias → `/products/families`), **`categories`** (Categorías →
> `/products/categories`), **`tags`** (Etiquetas → `/products/tags`).
> Menú grupo **Catálogo**.

## Propósito y alcance

**Entra:**

- Entidad **Product** (`products`): CRUD por Company; nombre llano; tipo
  físico/servicio inmutable; status Inactive al crear; soft delete;
  Edit con `RecordEditLayout` + tabs General / Imágenes / Documentos /
  Unidades / Precios; listado `/products`.
- **Unidades** (tab Edit, 2 columnas): pivote N:N `product_unit` ↔
  `Unit` Admin global; ≤1 preferida (`is_default`) + ≤1 base (`is_base`)
  + `factor_to_base` `decimal(20,6)` (1 alt = N base); sync `PUT …/units`
  con `catalogue.update` (sin exigir `units.*`). Maestro: CTA «Gestionar
  unidades» abre modal (búsqueda + checkboxes Active/vinculadas) que
  actualiza solo el draft del form; panel lista solo adoptadas (chips +
  coef); empty state (0 adoptadas) deshabilita base/preferida y muestra
  fallback a `Unit.is_default` vía `resolved_sale_unit`. Columna
  cantidades: `moq` + `sale_increment` `decimal(20,2)` default 1.00;
  UoM de venta = preferida → `Unit.is_default` (`ProductSaleUnit::resolve`).
- **Precios** (tab Edit, Capa 0): entidad `ProductPrice` / `product_prices`
  versionada (`reference_cost` decimal 4, `base_sale_price` decimal 3,
  `currency_id` nullable = moneda default company al grabar; status
  `current`|`superseded`); ≤1 vigente; cada guardado supersede +
  crea `current` (`RecordProductPrice`); sync `PUT …/prices` con
  `catalogue.update`. UI: chrome ficha + input group moneda + importes
  compactos `text-right`. Props Edit: `current_price`, `price_history`,
  `default_currency`.
- **Clasificación** en Edit → General: Family 0..1 (`family_id`),
  Categories 0..N (`category_product`), Tags 0..N (`product_tag`);
  pickers Active (+ ya vinculados); alta in situ de Tag Active si
  `tags.create` (`POST /products/tags/quick`). Create de producto sigue
  solo nombre+tipo.
- **ProductImage** / **ProductDoc**: tabs en Edit; disco `local` privado;
  elegibilidad fuera de Edit = Active ∧ public.
- **Family** (`families`): maestro plano; slug auto; CRUD
  `/products/families`; vínculo opcional Product↔Family 0..1.
- **Category** (`categories`): árbol N (`parent_id`); anti-ciclo; delete
  bloqueado con hijos; CRUD `/products/categories`; pivote Product↔Category.
- **Tag** (`tags`): maestro plano (≠ CSV v1); slug auto; status;
  Auditable; CRUD `/products/tags`; pivote Product↔Tag.
- Module `products` + Functionalities `catalogue` + `families` +
  `categories` + `tags` + menú.

**No entra:**

- Traducciones del nombre; SKU/código; IVA; cuentas.
- Máximo de pedido; overrides canal; roles stock-venta-compra legacy;
  CRUD Unit Admin de ficha (flag `is_default` editable en Configuración → Unidades).
- Tab Clasificación; Family↔Category N:N (**abandonado** — no pendiente).
- Tarifas tipológicas A/B/C como catálogo aparte; resolución en pedido (Fases 4–5).
- Thumbs en Index; MediaPicker/Galería; OCR/preview/versionado docs.
- Consumo Sales/Inventory/Purchasing; entrega cross-company (R-TEN-10).

**Entra (Index):** filtros avanzados ServerTable en Artículos (`catalog.products`)
con presets personales (máx. 5) + filterable name/type/status/familia/
categoría/etiqueta.

**Backlog precios de venta (roadmap):**
- **Fase 1 (hecha en Admin):** defaults modalidad+valores en
  `CustomerProvider` (`none`|`discount`|`margin`).
- **Fase 2:** defaults en Worksite/CC (sustituyen ficha cliente; reset
  seguro al cambiar radio).
- **Fase 3:** precio pactado producto×cliente×CC.
- **Fase 4:** motor de resolución de precio de partida.
- **Fase 5:** enganche pedido/líneas + snapshot de valores.
- **Invariantes (contrato, sin código aquí):** ficha≠documento; cliente↔CC
  se pisan (no concatenan); pactado pisa ficha; descuentos de pedido en
  cascada; sin margen nuevo en pedido; snapshot de valores en documento.

## Entidades

| Entidad | Tabla | Dominio | Notas |
|---|---|---|---|
| `Product` | `products` | Catalog | `BelongsToCompany`; soft delete; `name`, `type`, `status`, `family_id` nullable; `moq`/`sale_increment` decimal(20,2); `units()` N:N; `prices()` / `currentPrice()` |
| `ProductPrice` | `product_prices` | Catalog | `BelongsToCompany` + Auditable; softDeletes; coste ref. decimal4 / venta base decimal3; `currency_id` nullable; `current`\|`superseded` |
| `ProductImage` | `product_images` | Catalog | path disco `local`; featured ≤1; public |
| `ProductDoc` | `product_docs` | Catalog | path disco `local`; sin featured; public |
| _(pivote)_ | `product_unit` | Catalog | `product_id`, `unit_id`, `is_default`, `is_base`, `factor_to_base` `decimal(20,6)`; lee `Unit` Admin |
| `Family` | `families` | Catalog | `BelongsToCompany`; `name`, `slug`, `status`; Auditable; Product 0..1 |
| `Category` | `categories` | Catalog | `parent_id` árbol N; Auditable; pivote `category_product` |
| `Tag` | `tags` | Catalog | `BelongsToCompany`; `name`, `slug`, `status`; Auditable; pivote `product_tag` |

## Dependencias

- **Admin** (Catalog → Admin = D): Company de sesión (`CurrentCompany`);
  lectura de `Unit` global para adopción en producto.
- Sin dependencia de dominio nueva.

## Librerías

Ninguna fuera del canon (`docs/standards/libraries.md`).

## Permisos y roles

| Functionality slug | Permisos Spatie | Roles seed (matriz) |
|---|---|---|
| `catalogue` | `catalogue.{view,viewAny,create,update,delete}` + `products.access` | manager: CRUD; guest: view |
| `families` | `families.{view,viewAny,create,update,delete}` + `products.access` | manager: CRUD; guest: view |
| `categories` | `categories.{view,viewAny,create,update,delete}` + `products.access` | manager: CRUD; guest: view |
| `tags` | `tags.{view,viewAny,create,update,delete}` + `products.access` | manager: CRUD; guest: view |

Imágenes, documentos, clasificación, unidades y precios en ficha: mutaciones vía
`ProductPolicy::update` (`catalogue.update`). Quick-create tag: `tags.create`.
Sync unidades: `PUT /products/{product}/units` (sin exigir `units.*`).
Sync precios: `PUT /products/{product}/prices` (sin Functionality aparte).

Module level: **Optional** (`products`). Rutas: `/products`, `/products/families`,
`/products/categories`, `/products/tags`, `/products/tags/quick`,
`/products/{product}/units`, `/products/{product}/prices`.

## Referencia v1

| v1 | v2 |
|---|---|
| `Product` / Livewire CRUD | `Product` Inertia + ServerTable (MVP campos) |
| Category 2 niveles | `Category` árbol N (`parent_id`) |
| Tags CSV multilocal | `Tag` entidad por company |
| Menú Catálogo | Module `products` + functionalities |
| Clasificación ficha | Edit/General: Family / Categories / Tags |
| Precios cimiento (`product_prices`) | `ProductPrice` versionado (Capa 0); tarifas → backlog |
| Family↔Category N:N | **Abandonado** (no backlog) |

## Migración de datos v1→v2

**No aplica** en estas oleadas (sin import masivo).

## Checklist de vinculaciones (§6)

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-01..V-06 | No | |
| V-07 | Sí | `catalogue.*` + `families.*` + `categories.*` + `tags.*` + `products.access` |
| V-08 | Sí | Menú Catálogo → Artículos / Familias / Categorías / Etiquetas |
| V-09 | Sí | Module `products` Optional (ya existía) |
| V-10..V-19 | No | |
| V-20 | Sí (Product, Family, Category, Tag) / No (adjuntos) | Auditable |
| V-21 | Sí | Rutas `/products*` bajo `module:products` |
| R-TEN-05 | Sí | Product + adjuntos + Family + Category + Tag con `company_id` |
| E2E | N/A | Feature HTTP basta |
