# Design

## Context

See `proposal.md` — Why. Hoy `Tariff.discount_rate` y
`ProfitMargin.margin_rate` son el único % del maestro.
`ResolveEffectiveCustomerPricing` elige tarifa/margen por cascada
CC×provider → CP → PVP y devuelve solo el % del maestro (sin id).
`ResolveStartingSalePrice` aplica ese % tras el pactado. v1:
`tariff_products_excluded` (tariff_id, product_id, discount) con
tab «Productos premium» en Edit tarifa y sección Tarifas en Precios
del producto (amarillo si ≠ maestro; % igual ⇒ borra fila). v2
añade el espejo en márgenes. Brief: no checkbox PVP; no replicar;
no Mis CC.

## Goals / Non-Goals

**Goals:** dos tablas Catalog; Actions upsert/delete; UI tabs +
tab Precios; lookup Premium en el motor; docs/glossary.

**Non-Goals:** checkbox global; replicar a otros maestros; pedidos
/ snapshot; compras; UI CRUD pactados; pricing en Mis CC;
Functionality/menú nuevos; versionar % en `product_prices`;
migración de datos v1.

**Excepciones:** ninguna. **E2E:** N/A (`e2e.md` §4 = pedido /
login / LineItems). **Ficha módulo nueva:** no; actualizar
`docs/modules/Catalog.md` (+ Admin.md motor) en apply.

## Decisions

### D1 — Tablas y modelos (Catalog)

- `tariff_product_exclusions` / `TariffProductExclusion`:
  `company_id`, `tariff_id`, `product_id`, `discount_rate`
  `decimal(8,4)` `[0,100]`, Auditable, timestamps, softDeletes.
  Unique `(tariff_id, product_id, deleted_at)` (patrón tenant del
  repo). Índices `(company_id, tariff_id)` y `(company_id, product_id)`.
- `profit_margin_product_exclusions` /
  `ProfitMarginProductExclusion`: igual con `profit_margin_id` +
  `margin_rate`.
- FKs `restrictOnDelete` (R-BD-06). `company_id` = sesión =
  maestro.company_id = product.company_id. `BelongsToCompany`.
- UI/docs: Productos Premium. Código/tablas: exclusions (v1).
- Factory por modelo.

**Descartado:** flag en `products`; % en `product_prices`;
reutilizar el unique solo del par sin `deleted_at`.

### D2 — Persistencia

Action upsert (tarifa y espejo margen):
1. Tenant: maestro y producto de la company de sesión.
2. Alta nueva: producto `status` Active **y** `currentPrice`;
   si no → reject. Physical y Service valen.
3. `%` numérico en `[0, 100]` (0 permitido).
4. Si `bccomp(%, % maestro, 4) === 0` → soft-delete si existía;
   no crear. Si no → upsert (restaurar soft-deleted del par si
   reaparece).
5. Quitar = soft delete. Alta duplicada del mismo par vivo = update.

La regla de igualdad se evalúa **al guardar Premium**, no al
cambiar el % del maestro después.

Alta en tab: el buscador solo ofrece productos Active con PVP
vigente de la company, excluyendo los ya Premium en ese maestro.
Campo % vacío al abrir (como v1); el usuario indica el %.

**Descartado:** persistir Premium igual al maestro «por si acaso»;
exigir solo `currentPrice` sin filtrar Active en el alta.

### D3 — Authz y rutas (R-URL-01)

Sin Functionality nueva. Nested estático **antes** de `{product}`.

| Superficie | Lectura | Mutar | Rutas |
|------------|---------|-------|--------|
| Tab Premium tarifa | Edit ya exige `tariffs.update` | `tariffs.update` | `GET/POST /admin/products/tariffs/{tariff}/premium-products`; `PUT/DELETE .../premium-products/{exclusion}`; `GET .../premium-products/options` |
| Tab Premium margen | `profit-margins.update` | igual | `/admin/products/profit-margins/{profit_margin}/premium-products*` |
| Secciones tab Precios | Edit producto (`catalogue.update`) | `catalogue.update` | `PUT /admin/products/{product}/premium-rates` |

Policy de cada exclusión: pertenencia `company_id` + permiso del
maestro (o `catalogue.update` en el PUT de Precios). FormRequests:
`exists` de product/tariff/margin acotados al tenant (R-TEN-07).
V-21: mismas rutas bajo `module:products`.

**Descartado:** Functionality `premium-products`; permiso nuevo.

### D4 — UI

- Tariff/ProfitMargin Edit: `RecordEditLayout` tabs General (form
  actual) + Productos Premium. Create sin tabs.
- Listado Premium: tabla sencilla (ref, nombre, %, acciones icono
  editar/quitar + `ConfirmDialog`). Index de maestros sigue en
  ServerTable; este tab es detalle acotado (patrón paneles CC).
- Alta/edición: diálogo (buscar producto + %).
- `ProductPricesPanel`: si `currentPrice`, debajo del histórico,
  sección Tarifas (maestros **Active** de la company, más Inactive
  si ya hay Premium de ese producto) y sección Márgenes igual.
  Campo %; fondo amarillo si hay fila Premium. Un Guardar para el
  bloque Tarifas+Márgenes (`PUT premium-rates` con arrays). Guardar
  coste/PVP sigue siendo `PUT .../prices` (no versiona Premium).
  Sin PVP: no se muestran las secciones.
- i18n es/en/ca: label «Productos Premium»; nunca «excluidos» en UI.
- Amarillo: clase de fondo en el input (espejo v1); % a la derecha.

**Descartado:** replicar; checkbox; ServerTable obligatorio en el
tab Premium; dos Guardar separados Tarifas vs Márgenes.

### D5 — Motor

- `ResolveEffectiveCustomerPricing` sigue eligiendo el maestro
  (cascada intacta) y **añade** `tariff_id` / `profit_margin_id`
  (null si PVP). No recibe Product: Premium es por producto.
- Lookup en Catalog (`LookupPremiumProductRate` o equivalente):
  `(tariff_id, product_id)` → `discount_rate`; margen análogo.
  Admin ya lee Catalog en el motor; no hay arista nueva.
- `ResolveStartingSalePrice`: si no pactado y mode discount/margin
  y hay maestro, sustituir el % por el Premium si existe. Mode
  `none`: Premium no aplica. Sin PVP: `missing_pvp` intacto.
- Pactado: sin lookup Premium.
- Breakdown proveedor: el % mostrado es el efectivamente aplicado.

**Descartado:** meter Product en la ficha efectiva; «saltar» a PVP
por ser Premium; aplicar Premium de otra tarifa distinta a la
efectiva.

### D6 — Docs / V-* (este change)

| Id | Aplica | Nota |
|----|--------|------|
| V-01..V-09, V-11..V-19 | No | Sin menú/permisos/stock/pedido/API |
| V-10 | Sí | Motor sustituye % vía lookup Catalog |
| V-20 | Sí | Auditable en ambas exclusiones |
| V-21 | Sí | Rutas nuevas bajo `module:products` |
| R-TEN-05 | Sí | Test cruzado por entidad |
| E2E | N/A | Feature HTTP basta |

- Glossary: ya en propose (Producto Premium tarifa/margen).
- Catalog.md / Admin.md: Premium hecho; retirar backlog
  «excluidos = futuro»; Fase 4 menciona lookup Premium.
- module-map: añadir entidades Catalog; Admin→Catalog ya es D de
  hecho (motor lee Product/Tariff); documentar si falta en matriz.

## Risks / Trade-offs

| Riesgo | Mitigación |
|--------|------------|
| Reabrir checkbox PVP | NonGoal + spec Premium ≠ PVP |
| Olvidar id maestro en ficha | D5 + test Premium obra |
| % `10` vs `10.0000` | `bccomp` escala 4 |
| Producto sin PVP o Inactive | reject + options filtradas |
| Unique con soft delete | unique + `deleted_at` |
| Pricing en Mis CC | NonGoal; tests de ausencia de UI |

## Migration Plan

1. Migraciones forward + models/Actions (BD local: no fresh).
2. Rutas + UI tabs y tab Precios.
3. Motor + tests.
4. Docs. Rollback = revert migraciones.

## Open Questions

Ninguna.
