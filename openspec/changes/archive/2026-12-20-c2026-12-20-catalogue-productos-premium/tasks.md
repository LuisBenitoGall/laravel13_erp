# Tasks — c2026-12-20-catalogue-productos-premium

## 1. Datos — TariffProductExclusion

- [x] 1.1 Migración `tariff_product_exclusions` (`company_id`,
      `tariff_id`, `product_id`, `discount_rate` decimal(8,4),
      Auditable, softDeletes, unique `(tariff_id, product_id,
      deleted_at)`, índices tenant, FKs restrict) — verificar
      `php artisan migrate` forward (sin fresh/wipe)
- [x] 1.2 Model `TariffProductExclusion` Catalog
      (`BelongsToCompany`, Auditable, SoftDeletes, casts
      decimal:4, relaciones Tariff/Product) + factory —
      verificar factory crea fila de la company
- [x] 1.3 Actions upsert/delete Premium tarifa: tenant; alta
      exige Product Active + `currentPrice`; `%` `[0,100]`;
      `bccomp` escala 4 igual al maestro ⇒ sin fila viva —
      verificar unit/feature Action (alta, 0%, igual, sin PVP)

## 2. Datos — ProfitMarginProductExclusion

- [x] 2.1 Migración `profit_margin_product_exclusions` espejo
      (`profit_margin_id`, `margin_rate`) — verificar migrate
      forward
- [x] 2.2 Model + factory espejo — verificar factory
- [x] 2.3 Actions upsert/delete Premium margen (mismas reglas
      D2) — verificar unit/feature Action

## 3. Backend HTTP y authz

- [x] 3.1 Policies de ambas exclusiones (company +
      `tariffs.update` / `profit-margins.update`; PUT Precios
      vía `catalogue.update`) + FormRequests tenant-safe
      (R-TEN-07) — verificar 403 sin permiso
- [x] 3.2 Controllers nested + `options` (productos Active con
      PVP, no ya Premium) + PUT `premium-rates`; rutas
      `/admin/products/tariffs/{tariff}/premium-products*`,
      `/admin/products/profit-margins/{profit_margin}/premium-products*`,
      `PUT /admin/products/{product}/premium-rates` bajo
      `module:products` (R-URL-01) — verificar
      `php artisan route:list --path=premium`
- [x] 3.3 Edit tarifa/margen/producto envían props Premium
      (listado, maestro %, can) — verificar Inertia
- [x] 3.4 V-21: `TariffsModuleAccessTest` /
      `ProfitMarginsModuleAccessTest` (o feature análogo)
      cubren una ruta Premium nueva (módulo off / sin permiso /
      OK) — verificar tests verdes

## 4. Motor (V-10)

- [x] 4.1 `ResolveEffectiveCustomerPricing` añade `tariff_id` /
      `profit_margin_id` del maestro efectivo (null si PVP);
      cascada CC→CP intacta — verificar tests cascada existentes
      verdes + assert de ids
- [x] 4.2 Lookup Catalog Premium + `ResolveStartingSalePrice`
      sustituye % si hay fila del maestro efectivo; pactado
      gana; `none` ignora Premium; `missing_pvp` intacto;
      breakdown muestra el % aplicado — verificar tests motor
      (Premium tarifa, Premium margen, Premium obra, pactado)

## 5. Frontend e i18n

- [x] 5.1 Tariff Edit: `RecordEditLayout` tabs General +
      Productos Premium (tabla, diálogo alta/edición, quitar
      ConfirmDialog); Create sin tabs; i18n es/en/ca
      «Productos Premium» — verificar UI
- [x] 5.2 ProfitMargin Edit: mismo patrón — verificar UI
- [x] 5.3 `ProductPricesPanel`: si hay PVP, secciones Tarifas y
      Márgenes, amarillo si Premium, Guardar `premium-rates`;
      sin PVP oculta secciones; PUT prices no toca Premium —
      verificar UI
- [x] 5.4 Tipos TS + `usePermissions` oculta mutaciones sin
      update — verificar fuente

## 6. Tests tenant y UI source

- [x] 6.1 Feature Premium tarifa: happy path tab + Precios;
      403; R-TEN-05 cruzado; % igual borra; 0%; sin PVP
      rechazado — verificar Pest
- [x] 6.2 Feature Premium margen: espejo + R-TEN-05 — verificar
      Pest
- [x] 6.3 Tests motor matriz F1–F4 + Premium; cascada CC gana
      y usa Premium de **esa** tarifa/margen — verificar Pest
- [x] 6.4 Feature/source: Edit maestro tiene tab Premium; no
      hay replicar; `/admin/companies/worksites/{id}/edit` sin
      tarifas/márgenes — verificar Pest/grep

## 7. Docs y cierre

- [x] 7.1 Catalog.md: entidades Premium; backlog excluidos
      hecho; V-10/V-20/V-21/R-TEN-05; Admin.md motor lookup
      Premium; module-map entidades Catalog (+ Admin→Catalog
      si la matriz no lo documenta) — verificar docs
- [x] 7.2 Pint dirty + PHPStan + tests del change en verde;
      sin migrate:fresh / wipe BD local

## Workflow follow-up

- Revisión Luis de la propuesta antes de apply.
- Tras apply: 25-architecture-review → 30-testing / archive.
- E2E 40: no aplica (`e2e.md` §4).
- Replicar Premium, F3 UI, F5 pedido, Mis CC pricing: fuera.
