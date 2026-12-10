# Tasks — c2026-12-10-commercial-link-worksite-tariffs

## 1. Datos y dominio

- [x] 1.1 Migración `worksite_provider_tariffs` + model
      `WorksiteProviderTariff` + factory + relaciones — verificar
      migrate + factory
- [x] 1.2 Actions assign / setDefault / detach (D2: primera default,
      promote, reject duplicado/ajena/Inactive; sin sync
      pricing_mode CP) — verificar feature Action

## 2. HTTP y resolve

- [x] 2.1 Controller nested + FormRequests (R-TEN-07 exists tariff
      acotado a provider sesión + Active) + Resource; rutas
      `/admin/companies/worksites/{worksite}/tariffs*`; authz
      update worksite / commercial-link — verificar route:list +
      HTTP
- [x] 2.2 `ResolveEffectiveCustomerPricing(CP, ?Worksite)` cascada
      CC→CP→PVP; `ResolveStartingSalePrice` pasa worksite a la
      ficha; source `worksite` — verificar tests cascade
- [x] 2.3 R-TEN-05: no mutar pool de otro provider; no tariff ajena
      — verificar feature

## 3. Frontend

- [x] 3.1 Panel reutilizable (Select+asignar; filas con Star default
      + Trash2/ConfirmDialog) en `Worksites/Edit` — verificar UI
- [x] 3.2 Embebido en flujo CC del Edit cliente cuando canManage —
      verificar; i18n es/en/ca

## 4. Docs y cierre

- [x] 4.1 Admin.md / Catalog.md / glossary / roadmap: pivote CC×
      provider; cascada; sin rates en fila worksites — verificar
      docs
- [x] 4.2 Suite acotada verde + Pint (+ PHPStan si toca); sin
      migrate:fresh / wipe BD local

## Workflow follow-up

- Revisión Luis → `/opsx:apply` → 25 → 30 archive.
- E2E 40: no aplica.
- Override pedido / márgenes / pulido tab Tarifas CP: fuera.
