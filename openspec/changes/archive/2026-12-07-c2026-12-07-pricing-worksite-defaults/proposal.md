# Proposal

## Why

La Fase 1 ya fija modalidad y valores en `CustomerProvider`. Falta el
nivel **Worksite/CC (obra)** con herencia/fallback y sustitución, para
que nuevos clientes sin condiciones cobren PVP y los CC puedan
sobrescribir solo cuando tengan valores propios — paso previo al
pactado y al motor de pedidos.

## What Changes

- Introducir **slice mínimo** de entidad `Worksite` (obra/CC) colgado
  de un `CustomerProvider`, con campos de pricing opcionales
  (lista % / margen) y estado **unset** (= hereda del cliente).
- Reglas de efectividad (documentadas + helpers/tests Fase 2; sin
  resolver pedidos aún):
  - CC unset → hereda cliente;
  - cliente `none` → PVP;
  - CC con valores en el modo del cliente → **sustituye** ficha cliente.
- Al cambiar el radio de modalidad del cliente → **reset seguro** de
  valores pricing de sus Worksites (quedan unset).
- UI de gestión de obras bajo la ficha del cliente comercial.
- Specs + docs roadmap (Fase 2 hecha; 3–5 pendientes).
- Tests acumulativos **Fase 1 + Fase 2**.

## Capabilities

### New Capabilities

- `worksite-pricing-defaults`: defaults de precio en Worksite/CC
  (herencia, unset, sustitución) y CRUD mínimo de obra del cliente.

### Modified Capabilities

- `customer-pricing-defaults`: reset de Worksites al cambiar modalidad
  del cliente; docs roadmap.
- `catalogue-product-prices`: backlog/docs — Fase 2 hecha en el roadmap.

## Impact

- Dominio **Admin**: modelo `Worksite`, migración, Actions, Policy/
  permisos (V-07/V-08 si menú o nested routes), UI nested en
  Customers, R-TEN-05.
- `UpdateCustomerProvider` dispara reset de pricing en Worksites.
- Catalog: solo docs/backlog.
- **No** pactado, motor pedido, snapshot, ni `ProductPrice`.
- E2E §4: N/A.

## Excepciones a standards

Ninguna (tenant vía `provider_id` como en `CustomerProvider`, si el
Worksite denormaliza esa columna).
