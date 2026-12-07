# Proposal

## Why

Con Fases 1–3 hechas (ficha cliente/obra, pactado + lookup), aún no hay
un **único servicio** que calcule el precio de partida de venta. Sin él
no se puede enganchar pedidos (F5) ni garantizar tests de matriz sobre
la jerarquía pactado → ficha → PVP.

## What Changes

- Nuevo servicio de dominio (Admin) que orquesta
  `LookupCustomerProductPrice`, `ResolveEffectiveCustomerPricing` y el
  PVP vigente (`ProductPrice`) y **calcula** el importe de partida.
- Cascada de descuentos de ficha y cálculo con margen sobre PVP;
  pactado pisa ficha.
- Resultado: precio resuelto (o `null` + aviso sin PVP), moneda,
  origen, desglose **solo proveedor** (el cliente ve el precio
  resuelto).
- Solo servicio + tests acumulativos F1–F4; sin UI ni pedidos.
- Docs roadmap: Fase 4 hecha; Fase 5 pendiente.

## Capabilities

### New Capabilities

- `sale-price-resolution`: resolución calculada del precio de partida
  de venta (producto × cliente comercial × obra opcional).

### Modified Capabilities

- `catalogue-product-prices`: backlog/docs — roadmap Fase 4 (motor)
  hecha; Fase 5 pendiente; invariante desglose solo proveedor.

## Impact

- Dominio **Admin** (`Support` + tests); lectura Catalog
  `Product`/`ProductPrice` sin mutar Capa 0.
- Reutiliza helpers F2/F3; no reabre persistencia F1–F3.
- Sin rutas HTTP / Functionality / menú / Inertia.
- E2E §4: N/A.
- `Admin.md` / `Catalog.md` / `module-map.md` tip si hace falta.

## Excepciones a standards

Ninguna.
