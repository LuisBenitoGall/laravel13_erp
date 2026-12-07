# Proposal

## Why

Con Fases 1–2 archivadas (defaults de ficha en cliente y obra), el
siguiente escalón del roadmap de precios de venta es el **precio
pactado**: un importe fijo producto × cliente comercial × obra
opcional que, cuando exista, pisa la ficha. Sin persistirlo no se
puede construir el motor de partida (F4) ni el enganche a pedido (F5).

## What Changes

- Nueva entidad Admin de **precios pactados** (nombre canónico en
  design): una fila = un alcance (producto + `customer_provider` +
  `worksite` nullable + `price`).
- Arquitectura A (un row por CC / por alcance sin obra); sin
  cabecera+pivote.
- Ancla comercial **solo** `customer_provider_id` (sin `provider_id`
  desnormalizado); tenant vía `customer_providers.provider_id`.
- Moneda = la del PVP / `ProductPrice` vigente del producto (sin
  columna moneda en el pactado).
- Persistencia + Actions/lookup + tests acumulativos F1+F2+F3.
- **Sin** UI CRUD en ficha cliente/producto (aplazado).
- Docs roadmap: Fase 3 = pactado persistido/lookup; F4–F5 pendientes.

## Capabilities

### New Capabilities

- `agreed-product-prices`: persistencia y lookup del precio pactado
  (importe fijo por producto × cliente comercial × obra opcional).

### Modified Capabilities

- `catalogue-product-prices`: backlog/docs — roadmap Fase 3 cubierta
  como pactado persistido; F4–F5 siguen pendientes; invariante
  “pactado pisa ficha”.

## Impact

- Dominio **Admin** (modelo + Actions + factory + R-TEN-05). Lectura
  de `Product` / `ProductPrice` (Catalog) solo para moneda/PVP
  vigente en tests/lookup docs — sin mutar Capa 0.
- **No** rutas Inertia de CRUD pactado, **no** Functionality/menú en
  este change (UI más tarde).
- **No** motor completo (F4), pedidos/snapshot (F5).
- `ResolveEffectiveCustomerPricing` (ficha) no se convierte en
  motor F4; helper de lookup de pactado aparte.
- module-map / Admin.md / Catalog.md / glosario (término precio
  pactado).
- E2E §4: N/A.

## Excepciones a standards

- **R-TEN-02 / BelongsToCompany:** la entidad de pactados **no** lleva
  columna `provider_id`/`company_id` propia (decisión Luis: evitar
  discrepancias con el CP). El aislamiento R-TEN-05 se cumple con
  scope/`whereHas` sobre `customer_providers.provider_id`. Documentado
  en design; no generalizar a otras entidades.
