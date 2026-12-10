# Tasks — c2026-12-10-commercial-link-customer-tariffs

## 1. Datos y dominio

- [x] 1.1 Migración `customer_provider_tariffs` + model
      `CustomerProviderTariff` (Admin) + factory + relaciones CP /
      Tariff — verificar migrate + factory
- [x] 1.2 Actions assign / setDefault / detach (+ reglas D2: primera
      default, promote, sync `pricing_mode` none↔discount, reject
      duplicado / tariff ajena / Inactive) — verificar unit/feature
      Action
- [x] 1.3 Drop `discount_rates` de `customer_providers`; adaptar
      `NormalizeCustomerPricing`, `UpdateCustomerProvider`,
      FormRequests, Resource, Create/Link defaults — verificar no
      queda escritura de rates libres

## 2. HTTP authz y resolve

- [x] 2.1 Controller nested + FormRequests + Resource; rutas
      `/admin/companies/customers/{cp}/tariffs*` (R-URL-01);
      authz `customers.view`/`update`; 404/403 si CP no es de sesión
      — verificar `route:list` + feature HTTP
- [x] 2.2 `ResolveEffectiveCustomerPricing`: modo `discount` lee
      tarifa default → `[discount_rate]`; sin default → PVP de rama
      — verificar tests resolve / StartingSalePrice acotados
- [x] 2.3 R-TEN-05: no mutar pool de CP de otra company; no asignar
      Tariff de otra company — verificar feature

## 3. Frontend solo Edit cliente

- [x] 3.1 Tab/panel Tarifas en `Customers/Edit` (no en
      `CommercialLinkGeneral` compartido; no en `Providers/Edit`):
      listar, asignar, marcar default, quitar; i18n — verificar UI
      es + grep Providers/Edit sin tarifas
- [x] 3.2 Props/options de tarifas Active del tenant en Edit cliente
      — verificar payload Inertia

## 4. Docs tests cierre

- [x] 4.1 Admin.md / Catalog.md / roadmap: pool CP hecho; cascada
      futura CC→CP→PVP; sin `discount_rates` libres; E2E N/A —
      verificar docs
- [x] 4.2 Reescribir tests F1 que usaban `discount_rates`; suite
      assignment + CustomerProvider + resolve en verde; Pint (+
      PHPStan si toca) — sin migrate:fresh / wipe BD local

## Workflow follow-up

- Revisión Luis → `/opsx:apply` → 25 → 30 archive.
- E2E 40: no aplica.
- Change futuro: `worksite` × `provider_id` × `tariff_id`.
- Márgenes / override pedido: fuera.
