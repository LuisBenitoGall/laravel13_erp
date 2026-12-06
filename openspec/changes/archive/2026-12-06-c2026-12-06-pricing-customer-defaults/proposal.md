# Proposal

## Why

El cimiento ProductPrice (PVP + coste ref.) ya existe, pero falta la
**modalidad comercial por cliente** acordada en explore (ninguno /
descuento / margen). Sin ella no se puede avanzar a CC, pactados ni
resolver pedidos. Es la Fase 1 del roadmap de precios de venta.

## What Changes

- Introducir el **slice mínimo** de `CustomerProvider` (glosario):
  relación tenant → Company cliente + campos de modalidad y valores
  por defecto de precio (no el engorde comercial completo).
- Radio **none | discount | margin** (default `none` → partida = PVP).
- Modo discount: lista ordenada de **≥1** % (JSON).
- Modo margin: **un** % de margen.
- UI Index/Edit (o ficha) de clientes comerciales del tenant + i18n.
- Documentar roadmap Fase 1–5 e invariantes de resolución/snapshot
  (sin implementar Fases 2–5).
- Specs nuevas + ajuste docs/backlog de `catalogue-product-prices`.

## Capabilities

### New Capabilities

- `customer-pricing-defaults`: modalidad y valores por defecto de
  precio en la ficha comercial del cliente (Fase 1).

### Modified Capabilities

- `catalogue-product-prices`: backlog/docs — roadmap de fases e
  invariantes; Fase 1 deja de ser solo “pendiente pricing_mode”.

## Impact

- Dominio **Admin** (entidad `CustomerProvider` mínima); Catalog solo
  docs/backlog (lectura del resolver = Fase 4).
- Migración, Policy, permisos, menú (V-07/V-08), R-TEN-05.
- **No** Worksite/CC, pactados, motor pedido, ni cambio de ProductPrice.
- E2E §4: N/A.
- module-map / Admin.md / Catalog.md / glosario si hace falta tip.

## Excepciones a standards

Ninguna.
