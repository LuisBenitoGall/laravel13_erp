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
> `c2026-12-06-pricing-customer-defaults` (Fase 1) +
> `c2026-12-07-pricing-worksite-defaults` (Fase 2) +
> `c2026-12-07-pricing-agreed-prices` (Fase 3) +
> `c2026-12-07-pricing-resolve-engine` (Fase 4 motor en Admin),
> `c2026-12-07-numbering-patterns-products` (patrones + `ref` /
> `manual_ref`; motor `NumberingPattern` en Admin),
> `c2026-12-20-catalogue-productos-premium` (Productos Premium tarifa/margen),
> `c2026-12-22-catalogue-product-stock-flags` (flags stock/lotes en Product).
> Dominio PHP: `App\Domains\Catalog`. Module SaaS **`products`** (Optional).
> Functionalities: **`catalogue`** (Artículos → `/products`), **`families`**
> (Familias → `/products/families`), **`categories`** (Categorías →
> `/products/categories`), **`tags`** (Etiquetas → `/products/tags`),
> **`product-patterns`** (Artículos patrones → `/products/patterns`).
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
  `default_currency`. Si hay PVP vigente: secciones Tarifas y Márgenes
  de Productos Premium (`PUT …/premium-rates`; no versiona `product_prices`).
- **Clasificación** en Edit → General: Family 0..1 (`family_id`),
  Categories 0..N (`category_product`), Tags 0..N (`product_tag`);
  pickers Active (+ ya vinculados); alta in situ de Tag Active si
  `tags.create` (`POST /products/tags/quick`). Create de producto sigue
  solo nombre+tipo.
- **Flags stock/lotes** en Edit → General (solo `physical`):
  `stock_management` y `batch_management`, default `false`. Sin stock,
  lotes oculto y persistido `false`. Create no muestra flags. Guardado
  con `catalogue.update` en este corte. Servicios quedan en `false`.
- **ProductImage** / **ProductDoc**: tabs en Edit; disco `local` privado;
  elegibilidad fuera de Edit = Active ∧ public.
- **Family** (`families`): maestro plano; slug auto; CRUD
  `/products/families`; vínculo opcional Product↔Family 0..1.
- **Category** (`categories`): árbol N (`parent_id`); anti-ciclo; delete
  bloqueado con hijos; CRUD `/products/categories`; pivote Product↔Category.
- **Tag** (`tags`): maestro plano (≠ CSV v1); slug auto; status;
  Auditable; CRUD `/products/tags`; pivote Product↔Tag.
- **Tariff** (`tariffs`): maestro plano; slug auto inmutable; `discount_rate`
  (% descuento sobre PVP); status default Active; Auditable; CRUD
  `/admin/products/tariffs*`. Asignación N+default a CustomerProvider =
  hecha (`customer_provider_tariffs`, tab Tarifas Edit cliente).
  Asignación a Worksite×provider hecha (`worksite_provider_tariffs`).
  Productos Premium de la tarifa: tab Edit + `tariff_product_exclusions`.
- **ProfitMargin** (`profit_margins`): maestro plano; slug auto inmutable;
  `margin_rate` (% margen de beneficio); status default Active; Auditable;
  CRUD `/admin/products/profit-margins*`. Asignación a CustomerProvider
  hecha (`customer_provider_profit_margins`, tab Márgenes Edit cliente).
  Asignación a Worksite×provider hecha (`worksite_provider_profit_margins`;
  modal Acciones tab CC Edit cliente).
  Productos Premium del margen: tab Edit + `profit_margin_product_exclusions`.
- **Referencia de producto**: `ref` (generada), `manual_ref` (libre),
  FK `numbering_pattern_id`; asignación de `ref` solo en Edit si vacía
  vía `NumberingService` (Admin); `ref` inmutable después; Create sin
  numerar.
- **Artículos patrones** (Functionality `product-patterns`): CRUD de
  `NumberingPattern` con `doc_type=product` (entidad en Admin; UI bajo
  Catálogo); ≥1 segmento `digits`; segmentos inmutables tras alta;
  rutas `/admin/products/patterns*`.
- Module `products` + Functionalities `catalogue` + `families` +
  `categories` + `tags` + `tariffs` + `profit-margins` + `product-patterns`
  + menú (orden: … Etiquetas → Tarifas → Márgenes de beneficio →
  Artículos patrones).

**No entra:**

- Traducciones del nombre; IVA; cuentas.
- Patrones de presupuesto/pedido/albarán/factura (`doc_type` distintos;
  mismo motor, changes futuros); segmento `|serie|`; preferencia de
  patrón por usuario; asignación de `ref` en Create.
- Máximo de pedido; overrides canal; roles stock-venta-compra legacy;
  CRUD Unit Admin de ficha (flag `is_default` editable en Configuración → Unidades).
- Tab Clasificación; Family↔Category N:N (**abandonado** — no pendiente).
- Replicar Productos Premium a otros maestros; checkbox PVP global.
- Tarifas tipológicas A/B/C; resolución en pedido (Fases 4–5).
- Thumbs en Index; MediaPicker/Galería; OCR/preview/versionado docs.
- Entrega cross-company (R-TEN-10). Inventory lee Product
  (`stock_management`, unidad, nombre) para kardex y
  existencias; Catalog no expone pantallas de stock.
- Histórico de movimientos, CRUD de lotes, Functionality Batch,
  Index de flags, candados al apagar flags con movimientos.
  El lote de arranque oculto (`1`) vive en Inventory
  (`c2026-12-29-inventory-lots`); Catalog solo guarda el flag.

**Entra (Index):** filtros avanzados ServerTable en Artículos (`catalog.products`)
con presets personales (máx. 5) + filterable name/type/status/familia/
categoría/etiqueta.

**Backlog precios de venta (roadmap):**
- **Fase 1 (hecha en Admin):** modalidad en `CustomerProvider`
  (`none`|`discount`|`margin`); modo `discount` alimentado por pool
  `customer_provider_tariffs` (N+default; % desde maestro `tariffs`;
  **sin** `discount_rates` libres en el CP). Modo `margin` alimentado por
  pool `customer_provider_profit_margins` (**sin** `margin_rate` libre en CP).
- **Fase 2 (hecha en Admin, `c2026-12-10-commercial-link-worksite-tariffs`):**
  sin rates embebidos en `worksites`; pool pivote
  `worksite_provider_tariffs` (N+default por worksite×provider);
  `ResolveEffectiveCustomerPricing(CP, ?Worksite)` cascada
  **CC → CP → PVP** (`source` worksite|customer|pvp).
- **Fase 3 (hecha en Admin):** precio pactado persistido/lookup
  (`CustomerProductPrice`; producto × `CustomerProvider` × centro de
  coste/`Worksite` opcional; moneda = PVP vigente; sin UI CRUD aún).
- **Fase 4 (hecha en Admin):** motor `ResolveStartingSalePrice` (pactado →
  ficha efectiva → PVP; descuento de ficha = `%` de tarifa default /
  margen sobre PVP, sustituido por Producto Premium del maestro×producto
  si existe; round 3; sin UI).
- **Fase 5:** enganche pedido/líneas + snapshot / override en pedido.
- **Invariantes (contrato, sin código aquí):** ficha≠documento; ficha
  a nivel CP + override opcional CC×provider (sin rates en fila
  `worksites`); pools N+default CP y CC; el centro de coste acota
  pactado y, si hay default CC, el % de ficha discount;
  **pactado pisa ficha**; **desglose solo proveedor** (cliente ve
  `resolved_price`); descuentos de pedido en cascada (F5); sin margen
  nuevo en pedido; snapshot de valores en documento.
- **Asignación Tariff→CP / Tariff→CC×provider:** hechas.
  **Asignación ProfitMargin→CP / ProfitMargin→CC×provider:** hechas
  (`customer_provider_profit_margins` / `worksite_provider_profit_margins`;
  cascada margin CC→CP→PVP). Productos Premium tarifa×producto y
  margen×producto (sustituyen el % del maestro efectivo; pactado gana).

## Entidades

| Entidad | Tabla | Dominio | Notas |
|---|---|---|---|
| `Product` | `products` | Catalog | `BelongsToCompany`; soft delete; `name`, `type`, `status`, `family_id` nullable; `moq`/`sale_increment` decimal(20,2); `ref` / `manual_ref` / `numbering_pattern_id`; `units()` N:N; `prices()` / `currentPrice()` |
| `NumberingPattern` | `numbering_patterns` | Admin | Motor transversal (company + `doc_type` + segments JSON); CRUD producto filtra `doc_type=product`; ≠ N tablas `*Patterns` v1 |
| `ProductPrice` | `product_prices` | Catalog | `BelongsToCompany` + Auditable; softDeletes; coste ref. decimal4 / venta base decimal3; `currency_id` nullable; `current`\|`superseded` |
| `ProductImage` | `product_images` | Catalog | path disco `local`; featured ≤1; public |
| `ProductDoc` | `product_docs` | Catalog | path disco `local`; sin featured; public |
| _(pivote)_ | `product_unit` | Catalog | `product_id`, `unit_id`, `is_default`, `is_base`, `factor_to_base` `decimal(20,6)`; lee `Unit` Admin |
| `Family` | `families` | Catalog | `BelongsToCompany`; `name`, `slug`, `status`; Auditable; Product 0..1 |
| `Category` | `categories` | Catalog | `parent_id` árbol N; Auditable; pivote `category_product` |
| `Tag` | `tags` | Catalog | `BelongsToCompany`; `name`, `slug`, `status`; Auditable; pivote `product_tag` |
| `Tariff` | `tariffs` | Catalog | `BelongsToCompany`; `name`, `slug`, `description`, `discount_rate`, `status`; Auditable; asignación CP + CC×provider hechas (Admin); Edit tabs General + Productos Premium |
| `ProfitMargin` | `profit_margins` | Catalog | `BelongsToCompany`; `name`, `slug`, `description`, `margin_rate`, `status`; Auditable; asignación CP + CC×provider hechas (Admin); Edit tabs General + Productos Premium |
| `TariffProductExclusion` | `tariff_product_exclusions` | Catalog | Producto Premium tarifa×producto; `discount_rate` decimal(8,4); unique `(tariff_id, product_id, deleted_at)`; Auditable; nested `/admin/products/tariffs/{tariff}/premium-products*`; V-20; R-TEN-05 |
| `ProfitMarginProductExclusion` | `profit_margin_product_exclusions` | Catalog | Producto Premium margen×producto; `margin_rate` decimal(8,4); unique `(profit_margin_id, product_id, deleted_at)`; Auditable; nested `/admin/products/profit-margins/{profit_margin}/premium-products*`; V-20; R-TEN-05 |

## Dependencias

- **Admin** (Catalog → Admin = D): Company de sesión (`CurrentCompany`);
  lectura de `Unit` global; `NumberingPattern` + `NumberingService` para
  `ref` de producto.
- Sin dependencia de dominio nueva (arista Catalog→Admin ya existía).

## Librerías

Ninguna fuera del canon (`docs/standards/libraries.md`).

## Permisos y roles

| Functionality slug | Permisos Spatie | Roles seed (matriz) |
|---|---|---|
| `catalogue` | `catalogue.{view,viewAny,create,update,delete}` + `products.access` | manager: CRUD; guest: view |
| `families` | `families.{view,viewAny,create,update,delete}` + `products.access` | manager: CRUD; guest: view |
| `categories` | `categories.{view,viewAny,create,update,delete}` + `products.access` | manager: CRUD; guest: view |
| `tags` | `tags.{view,viewAny,create,update,delete}` + `products.access` | manager: CRUD; guest: view |
| `tariffs` | `tariffs.{view,viewAny,create,update,delete}` + `products.access` | manager: CRUD; guest: view |
| `profit-margins` | `profit-margins.{view,viewAny,create,update,delete}` + `products.access` | manager: CRUD; guest: view |
| `product-patterns` | `product-patterns.{view,viewAny,create,update,delete}` + `products.access` | manager: CRUD; guest: view |

Imágenes, documentos, clasificación, unidades y precios en ficha: mutaciones vía
`ProductPolicy::update` (`catalogue.update`). Quick-create tag: `tags.create`.
Sync unidades: `PUT /products/{product}/units` (sin exigir `units.*`).
Sync precios: `PUT /products/{product}/prices` (sin Functionality aparte).
Asignación `ref` / `manual_ref` en Edit: `catalogue.update`.

Module level: **Optional** (`products`). Rutas: `/products`, `/products/families`,
`/products/categories`, `/products/tags`, `/products/tags/quick`,
`/products/tariffs`, `/products/profit-margins`, `/products/patterns`,
`/products/tariffs/{tariff}/premium-products*`,
`/products/profit-margins/{profit_margin}/premium-products*`,
`/products/{product}/units`, `/products/{product}/prices`,
`/products/{product}/premium-rates`
(prefijo `/admin` vía `bootstrap/app.php`).

## Referencia v1

| v1 | v2 |
|---|---|
| `Product` / Livewire CRUD | `Product` Inertia + ServerTable (MVP campos) |
| Category 2 niveles | `Category` árbol N (`parent_id`) |
| Tags CSV multilocal | `Tag` entidad por company |
| Menú Catálogo | Module `products` + functionalities |
| Clasificación ficha | Edit/General: Family / Categories / Tags |
| Precios cimiento (`product_prices`) | `ProductPrice` versionado (Capa 0); tarifas → backlog |
| `ProductPatterns` + serialize | `NumberingPattern` JSON + `NumberingService`; Functionality `product-patterns` |
| `ref` / `manual_ref` | mismos campos; asignación solo Edit; contador FOR UPDATE (no `count`) |
| Family↔Category N:N | **Abandonado** (no backlog) |

## Migración de datos v1→v2

**No aplica** en estas oleadas (sin import masivo).

## Checklist de vinculaciones (§6)

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-01..V-03 | No | |
| V-04 | Sí | `NumberingPattern` + `NumberingService` (ref producto) |
| V-05..V-06 | No | |
| V-07 | Sí | `catalogue.*` + `families.*` + `categories.*` + `tags.*` + `tariffs.*` + `profit-margins.*` + `product-patterns.*` + `products.access` |
| V-08 | Sí | Menú Catálogo → Artículos / Familias / Categorías / Etiquetas / Tarifas / Márgenes de beneficio / Artículos patrones |
| V-09 | Sí | Module `products` Optional (ya existía) |
| V-10 | Sí | Motor Admin sustituye % vía lookup Catalog (`LookupPremiumProductRate`) |
| V-11..V-19 | No | V-15 migración patrones v1 = no en este change |
| V-20 | Sí (Product, Family, Category, Tag, Tariff, ProfitMargin, TariffProductExclusion, ProfitMarginProductExclusion, NumberingPattern) / No (adjuntos) | Auditable |
| V-21 | Sí | Rutas `/products*` incl. `/products/tariffs*`, `/products/profit-margins*`, Premium nested y `/products/patterns*` bajo `module:products` |
| R-TEN-05 | Sí | Product + adjuntos + Family + Category + Tag + Tariff + ProfitMargin + exclusiones Premium + NumberingPattern con `company_id` |
| E2E | N/A | Feature HTTP basta; E2E §4 N/A (design) |
