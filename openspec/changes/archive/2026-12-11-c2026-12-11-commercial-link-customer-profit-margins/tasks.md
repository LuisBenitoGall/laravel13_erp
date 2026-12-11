# Tasks — c2026-12-11-commercial-link-customer-profit-margins

## 1. Datos y dominio

- [x] 1.1 Migración `customer_provider_profit_margins` + model +
      factory + relaciones — verificar migrate + factory
- [x] 1.2 Actions assign / setDefault / detach (D2 sync
      none↔margin; promote; reject duplicado/ajeno/Inactive) —
      verificar feature Action
- [x] 1.3 Drop `margin_rate` de `customer_providers`; adaptar
      Normalize / Update / FormRequest / Resource — verificar sin
      rate libre

## 2. HTTP y resolve

- [x] 2.1 Controller nested + FormRequests (R-TEN-07 exists
      profit_margins acotado) + Resource; rutas
      `customers/{cp}/profit-margins*`; authz customers — verificar
      route:list + HTTP; 404 Providers
- [x] 2.2 Endpoint/UI persist `pricing_mode` desde General (cliente)
      — verificar PATCH/PUT
- [x] 2.3 `ResolveEffectiveCustomerPricing` mode margin desde pool
      default; tests resolve / StartingSalePrice acotados — verificar
- [x] 2.4 R-TEN-05 cross-company — verificar feature

## 3. Frontend Edit cliente

- [x] 3.1 Radio Ninguno/Tarifa/Margen + ayuda solo en General
      cliente; ocultar en Providers — verificar
- [x] 3.2 Tabs Tarifas/Márgenes condicionados (`none` = ninguno) —
      verificar
- [x] 3.3 Tab Márgenes: panel Star/Trash2 + ConfirmDialog + Select;
      i18n — verificar UI

## 4. Docs y cierre

- [x] 4.1 Admin.md / Catalog.md / glossary / roadmap — verificar
- [x] 4.2 Suites assignment + CustomerProvider + resolve verdes;
      Pint (+ PHPStan); sin migrate:fresh / wipe BD local

## Workflow follow-up

- Revisión Luis → `/opsx:apply` → 25 → 30 archive.
- E2E 40: no aplica.
- CC×margen: change futuro.
