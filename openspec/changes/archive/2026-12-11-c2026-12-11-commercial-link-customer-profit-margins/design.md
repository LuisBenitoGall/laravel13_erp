# Design

## Context

See `proposal.md` — Why. Espejo del change
`commercial-link-customer-tariffs`. Existe `pricing_mode` y
`margin_rate` libre; tab Tarifas condicionado aún no por radio UI;
`CommercialLinkGeneral` compartido — el radio solo en rama cliente.

## Goals / Non-Goals

**Goals:** pivote N+default; drop `margin_rate`; radio General;
tabs condicionados; tab Márgenes; resolve margin desde pool; docs.

**Non-Goals:** CC×margen; override pedido; UI proveedores;
cambiar maestro ProfitMargin.

**Excepciones:** ninguna. **E2E:** N/A. **Ficha módulo nueva:** no.

## Decisions

### D1 — Tabla

- `customer_provider_profit_margins` /
  `CustomerProviderProfitMargin` (Admin).
- `customer_provider_id`, `profit_margin_id`, `is_default`,
  Auditable, softDeletes.
- Unique CP+margen; ≤1 default por CP (Action + promote).
- Sin copiar `margin_rate`.

### D2 — Reglas pool (espejo tarifas)

- ProfitMargin: `company_id` = CP.`provider_id` = sesión; Active.
- Primera asignación: default; si mode `none` → `margin`.
- Vaciar último: si mode `margin` → `none`.
- Radio cambia mode **sin** borrar pools ocultos.
- Assign tarifas (existente) no toca pool márgenes y viceversa.

### D3 — Drop `margin_rate`

- Migración drop column.
- `NormalizeCustomerPricing` / Update / FormRequest / Resource:
  sin `margin_rate` libre; mode `margin` ya no exige % en request
  (el % sale del pool).
- Tests F1 que usaban `margin_rate` → pool + factory.

### D4 — Resolve

- `ResolveEffectiveCustomerPricing`: mode `margin` → default del
  pool márgenes → `margin_rate` string; sin default → is_pvp.
- `discount` / cascada CC tarifas: sin cambio de contrato salvo
  docs.
- `none` → PVP.

### D5 — UI

- Radio + HelpTip/copy en **Customers** `CommercialLinkGeneral`
  solo si `ownSide === 'customer'` (o prop `showPricingMode`);
  Providers: sin radio.
- Persistencia: PATCH dedicado o UpdateCustomerProvider solo
  `pricing_mode` (10/20 eligen endpoint mínimo).
- `Customers/Edit`: tabs Tarifas / Márgenes filtrados por mode;
  `none` omite ambos.
- Tab Márgenes: panel espejo `CustomerTariffsPanel` (Star/Trash2 +
  ConfirmDialog).
- Rutas: `/admin/companies/customers/{cp}/profit-margins*`.

### D6 — Vinculaciones

- V-07/V-08: no Functionality nueva.
- V-20: sí. R-TEN-05/07: sí (exists profit_margin acotado).
- Docs Catalog backlog: asignación CP hecha; CC = futuro.

## Risks / Trade-offs

| Riesgo | Mitigación |
|--------|------------|
| General compartido | Gate `ownSide` / prop |
| Mode margin sin pool | Resolve PVP; UI puede avisar |
| Tests legacy margin_rate | Reescritura en el change |

## Migration Plan

1. Tabla + Actions.
2. Drop `margin_rate` + Normalize/Update/Resolve.
3. Radio + tabs + panel.
4. Docs + tests. Rollback = revert migraciones.

## Open Questions

Ninguna.
