# Design

## Context

See `proposal.md` — Why. Espejo de
`commercial-link-worksite-tariffs` + pool CP márgenes ya hecho.
`ResolveEffectiveCustomerPricing` en modo `margin` solo lee el
default CP; Acciones CC del Edit cliente muestran siempre
`showTariffs`. Brief: pool CC×provider márgenes; cascada margin;
botón Acciones según `pricing_mode`; Edit maestro Worksite fuera.

## Goals / Non-Goals

**Goals:** pivote N+default; Actions espejo tarifas CC; modal
márgenes desde Acciones; gating botón por modalidad; cascada
resolve margin; docs.

**Non-Goals:** override pedido (F5); productos excluidos; UI
proveedores; radio General (ya hecho); Edit maestro Worksite
(pestaña Tarifas intacta; sin pestaña Márgenes); rates en fila
`worksites`.

**Excepciones:** ninguna. **E2E:** N/A. **Ficha módulo nueva:** no.

## Decisions

### D1 — Tabla y modelo

- `worksite_provider_profit_margins` /
  `WorksiteProviderProfitMargin` (Admin).
- Columnas: `worksite_id`, `provider_id` (FK companies),
  `profit_margin_id`, `is_default`, Auditable, timestamps,
  softDeletes.
- Unique `(worksite_id, provider_id, profit_margin_id)` (vivas).
- ≤1 default por `(worksite_id, provider_id)` vía Action.
- Sin `margin_rate` en pivote.

### D2 — Reglas de pool (espejo WorksiteProviderTariff)

- ProfitMargin: `company_id` = `provider_id` de la fila = sesión en
  mutaciones UI; Active; no soft-deleted.
- Primera asignación del par → `is_default=true`.
- Set default desmarca otras del mismo par.
- Detach default con restantes → promover otra del mismo par.
- Duplicado / ajena / Inactive → reject.
- **No** sync `pricing_mode` del CP al tocar pool CC (igual que
  tarifas CC).

### D3 — UI Acciones y modal (brief)

**Elegida: solo circuito Edit cliente; botón según modalidad.**

```
pricing_mode CP
  none     → sin botón precios CC
  discount → BadgePercent → WorksiteTariffsDialog (existente)
  margin   → BadgePercent → WorksiteProfitMarginsDialog (nuevo)
```

- Misma ranura Acciones; tooltip/título i18n distinto
  (tarifas vs márgenes).
- Modal márgenes: mismo patrón que `WorksiteTariffsDialog`
  (Select + asignar; Star default; Trash2 + ConfirmDialog).
- Rutas nested R-URL-01, p. ej.
  `/admin/companies/worksites/{worksite}/profit-margins*`.
- Authz: reutilizar `WorksiteTariffAuthorization` / commercial-link
  manage (o espejo `WorksiteProfitMarginAuthorization`).
- `provider_id` mutaciones = CurrentCompany.
- Props: sustituir `showTariffs` por gating desde
  `customer.pricing_mode` en `Customers/Edit` →
  `CommercialLinkWorksitesTab` / Panel.

**Descartado:** pestaña Márgenes en `Worksites/Edit` (brief NonGoal;
  tarifas maestro pueden seguir). Dos botones Acciones simultáneos.

### D4 — Cascada resolve margin

- Extender `ResolveEffectiveCustomerPricing` modo `margin`:
  1. si worksite ≠ null → default
     `WorksiteProviderProfitMargin` where worksite_id +
     provider_id = CP.provider_id → rate; source `worksite`
  2. else / vacío → default `CustomerProviderProfitMargin`;
     source `customer`
  3. else → PVP; source `pvp`
- Modo `discount` / `none`: sin cambio de contrato.
- `ResolveStartingSalePrice` ya pasa `?Worksite` a la ficha;
  verificar rama margin usa source worksite.

### D5 — Vinculaciones / docs

- V-07/V-08: no Functionality nueva.
- V-20: sí Auditable.
- R-TEN-05 / R-TEN-07: provider_id = sesión; exists profit_margin
  acotado al provider.
- Glossary: `WorksiteProviderProfitMargin`; actualizar
  ProfitMargin (CC×margen hecho).
- Admin.md / Catalog.md / roadmap: CC×margen hecho.

## Risks / Trade-offs

| Riesgo | Mitigación |
|--------|------------|
| Pool compartido entre clientes | Docs: worksite×provider; botón solo edita pool del mode del CP en ficha |
| Olvidar gating Acciones | Task + escenario spec modal solo discount/margin |
| Authz CC contraparte | Reusar gates tarifas CC |

## Migration Plan

1. Migración + model/Actions.
2. Rutas + modal + gating Acciones.
3. Resolve margin + tests cascade.
4. Docs. Rollback = revert migraciones.

## Open Questions

Ninguna.
