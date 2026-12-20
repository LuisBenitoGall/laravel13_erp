# Tasks — c2026-12-11-commercial-link-worksite-profit-margins

## 1. Datos y dominio

- [x] 1.1 Migración `worksite_provider_profit_margins` + model
      `WorksiteProviderProfitMargin` + factory + relaciones —
      verificar migrate + factory
- [x] 1.2 Actions assign / setDefault / detach (D2: primera default,
      promote, reject duplicado/ajeno/Inactive; sin sync
      pricing_mode CP) — verificar feature Action

## 2. HTTP y resolve

- [x] 2.1 Controller nested + FormRequests (R-TEN-07 exists
      profit_margin acotado a provider sesión + Active) + Resource;
      rutas `/admin/companies/worksites/{worksite}/profit-margins*`;
      authz update worksite / commercial-link — verificar route:list
      + HTTP
- [x] 2.2 `ResolveEffectiveCustomerPricing` modo `margin` cascada
      CC→CP→PVP + source `worksite`; rama discount/none intacta —
      verificar tests cascade margin
- [x] 2.3 R-TEN-05: no mutar pool de otro provider; no margen ajeno
      — verificar feature

## 3. Frontend

- [x] 3.1 Modal márgenes CC (espejo `WorksiteTariffsDialog`: Select +
      Star/Trash2 + ConfirmDialog) — verificar UI
- [x] 3.2 Gating Acciones en tab CC Edit cliente según
      `pricing_mode` (`none` oculto / `discount` tarifas /
      `margin` márgenes); i18n es/en/ca — verificar; **sin**
      pestaña márgenes en `Worksites/Edit`

## 4. Docs y cierre

- [x] 4.1 Admin.md / Catalog.md / glossary / roadmap: pivote
      CC×margen; cascada margin; Acciones por modalidad; CC×margen
      ya no backlog — verificar docs
- [x] 4.2 Suite acotada verde + Pint (+ PHPStan si toca); sin
      migrate:fresh / wipe BD local

## Workflow follow-up

- Revisión Luis → `/opsx:apply` → 25 → 30 archive.
- E2E 40: no aplica.
- Override pedido / Edit maestro márgenes / productos excluidos:
  fuera.
