<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-05-catalogue-product-prices
Rule: 10-architecture
Summary: Capa 0 de tarifas SaaS: cimiento de precios versionados por
  Product (Company) con coste de referencia, precio de venta base e
  histórico (una vigente), sin motores de tarifa aún.
Goals:
- Introducir el **tronco común** a futuras modalidades de tarificación:
  ficha/registro de precios del artículo **versionado** por tenant
  (Company), con histórico (espíritu v1 `product_prices`, sin clonar
  columnas rígidas `sale_rate_1..5`).
- Cada versión SHALL guardar al menos: **coste de referencia** y
  **precio de venta base / lista** (punto de partida que luego cada
  company podrá usar como PVP, base de %, base de margen, etc. según
  modalidades futuras).
- **Una sola versión vigente** por producto; al cambiar precios se
  archiva/cierra la vigente y nace una nueva (histórico intocable en
  lo ya cerrado — detalle lo fija 10).
- UI en la **ficha Producto** (tab o sección que fije 10) para ver
  vigente, editar/guardar (nueva versión) y consultar histórico.
- Specs Catalog (+ capability que 10 nombre); docs `Catalog.md`; Pest
  (vigencia única, tenant R-TEN-05, decimales según standards).
- Dejar el cimiento **listo** para Capa 1 (`pricing_mode` por company)
  y Capa 2 (listas A/B/C, %, margen, overrides) **sin implementarlas**
  en este change.
NonGoals:
- Modalidades de tarifa (listas A/B/C, % sobre base, margen sobre
  coste, override cliente/obra, escalados).
- Setting `pricing_mode` por company (Capa 1 — change posterior).
- Resolver precio en pedidos/presupuestos/tienda.
- Costes automáticos desde compras/albaranes (el coste ref. de Capa 0
  se edita; recalculo real = después).
- Clonar tal cual v1 (`sale_rate_1..5` fijos, floats legacy).
- IVA, SKU, tarifas tipológicas empresa/obra.
Skills:
- openspec-propose
- tenancy-rbac
- laravel-best-practices
- inertia-react-development
- testing-best-practices
- v1-reference
Notes:
- Origen: `/opsx-explore` post cierre Units; Luis prioriza tarifas con
  enfoque **SaaS multi-modalidad** (no solo ad hoc Viuda Vila).
- Decisión Luis: el cimiento (coste ref. + venta base + histórico)
  ya es útil porque cada empresa lo interpretará luego como PVP/base/…
  → **primera fase = solo Capa 0**.
- Capas acordadas en explore: 0 cimiento → 1 modo company → 2 motor
  de cada modalidad.
- Visión §2.6 menciona `ProductPrices` versionado + 5 tarifas + A/B/C;
  este change solo el tronco versionado; tarifas tipológicas = después.
- v1: `product_prices` (costes + sale_rate_1..5 + status) = línea a
  seguir en espíritu, no plantilla de esquema.
- Decimales: mandan standards (venta 3 / coste 4 / totales 2); 10 no
  inventa otras escalas.
- Nombres de entidad/columnas/tab UI los fija 10.
- Misión explore: **solo brief** → `/opsx-propose` en sesión nueva.


## ADDED Requirements

### Requirement: Precios versionados por Product
El sistema SHALL persistir precios de Product por Company en versiones
con histórico. En todo momento SHALL haber como máximo una versión
vigente por producto. SHALL NOT guardar el precio solo como campo
mutable único en `products` sin historial.

#### Scenario: Primera versión
- **WHEN** un actor autorizado guarda por primera vez coste de
  referencia y precio de venta base de un producto
- **THEN** existe una versión vigente con esos importes

#### Scenario: Nueva versión
- **WHEN** un actor autorizado cambia los importes y guarda
- **THEN** la versión anterior deja de estar vigente y la nueva queda
  como única vigente

#### Scenario: Histórico consultable
- **WHEN** un actor autorizado consulta el histórico de precios del
  producto
- **THEN** ve las versiones no vigentes además de la vigente

### Requirement: Coste de referencia y precio de venta base
Cada versión vigente SHALL incluir un coste de referencia y un precio
de venta base (lista / punto de partida). Esos importes SHALL ser el
cimiento compartido para modalidades futuras (PVP, base de %, base de
margen, etc.) sin implementar aún esas modalidades.

#### Scenario: Guardar cimiento
- **WHEN** se guarda una versión con coste de referencia y precio de
  venta base
- **THEN** ambos quedan persistidos en la versión vigente

### Requirement: UI precios en ficha Producto
La ficha Edit de Product SHALL permitir gestionar la versión vigente
(y ver histórico) del cimiento de precios, con autorización alineada
al catálogo de producto (`catalogue.update` o la que fije 10).

#### Scenario: Editar vigente
- **WHEN** un actor autorizado abre la ficha del producto en la zona
  de precios
- **THEN** puede ver/editar el cimiento vigente y guardar (nueva
  versión según la regla de histórico)

#### Scenario: Aislamiento tenant
- **WHEN** un actor intenta mutar precios de un producto de otra
  company
- **THEN** la operación se rechaza


## MODIFIED Requirements

### Requirement: Alcance módulo Catalog (ficha)
El alcance documentado de Catalog SHALL pasar a incluir el cimiento
de precios versionados del Product (Capa 0); las modalidades de
tarifa y `pricing_mode` siguen fuera / backlog explícito.

#### Scenario: Docs Catalog
- **WHEN** se consulte `docs/modules/Catalog.md` tras el change
- **THEN** describe precios versionados (coste ref. + venta base +
  histórico) y deja tarifas/modos como pendientes
