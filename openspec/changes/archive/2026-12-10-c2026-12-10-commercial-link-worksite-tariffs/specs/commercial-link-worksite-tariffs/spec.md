# Spec Delta — commercial-link-worksite-tariffs

## Purpose

Asignación de N tarifas de venta del maestro Catalog a un centro de
coste por proveedor otorgante, con una por defecto, y cascada de
resolución CC → CustomerProvider → PVP (sin override de pedido).

## ADDED Requirements

### Requirement: Tabla worksite_provider_tariffs
El sistema SHALL persistir asignaciones en `worksite_provider_tariffs`
con `worksite_id`, `provider_id` (Company otorgante), `tariff_id`,
`is_default`, Auditable, timestamps y soft delete. SHALL NOT copiar
`discount_rate`. Unique `(worksite_id, provider_id, tariff_id)` entre
no eliminados. Como máximo una fila `is_default` true por par
worksite×provider entre no eliminados.

#### Scenario: Pools distintos por proveedor
- **WHEN** el provider ACME asigna dos tarifas a un CC y el provider
  PROVEX asigna tres tarifas distintas al mismo CC
- **THEN** cada provider tiene su propio pool (y su default) sobre
  ese worksite

#### Scenario: Default único por par
- **WHEN** se marcan defaults en el pool de un provider sobre un CC
- **THEN** hay como máximo una fila `is_default` true para ese
  worksite×provider

#### Scenario: Duplicado rechazado
- **WHEN** se asigna de nuevo la misma tarifa al mismo
  worksite×provider
- **THEN** la operación se rechaza

### Requirement: Tarifas del provider otorgante Active
Las tarifas asignables SHALL pertenecer a la company del
`provider_id` otorgante y SHALL estar Active. El `provider_id` de
las mutaciones de sesión SHALL ser la company de sesión
(CurrentCompany). SHALL rechazar tarifas ajenas o Inactive.

#### Scenario: Tarifa de otra company
- **WHEN** se intenta asignar un `tariff_id` cuyo `company_id` no es
  el `provider_id` de la asignación
- **THEN** la operación se rechaza

### Requirement: UI de gestión del pool CC×provider
El sistema SHALL exponer listado/alta/cambio de default/baja del pool
para el provider de sesión sobre un Worksite autorizado, bajo URIs
R-URL-01 anidadas al worksite. SHALL reutilizar el mismo panel en
Edit Worksite de sesión y, cuando el actor pueda gestionar el CC en
el circuito cliente, en ese flujo. Authz alineada a gestión del
Worksite (`worksites.*` / reglas commercial-link existentes).

#### Scenario: Edit Worksite sesión
- **WHEN** un actor con permiso gestiona un CC de su perímetro en
  Edit Worksite
- **THEN** puede asignar, marcar default y quitar tarifas de su
  pool (`provider_id` = sesión)

#### Scenario: Tenant
- **WHEN** se muta el pool
- **THEN** `provider_id` es la company de sesión y no se mutan pools
  de otro provider (R-TEN-05)

### Requirement: Cascada CC → CP → PVP
Al resolver la ficha en modalidad `discount` con Worksite opcional,
el sistema SHALL usar el `discount_rate` de la tarifa default del
pool worksite×`provider_id` del CP si el pool no está vacío; si está
vacío, la tarifa default del CustomerProvider; si tampoco, PVP.
SHALL NOT implementar override de documento.

#### Scenario: CC con pool gana
- **WHEN** hay CC con tarifa default para el provider del CP y
  también pool en el CP
- **THEN** los rates efectivos vienen de la tarifa default del CC

#### Scenario: CC vacío cae a cliente
- **WHEN** el CC no tiene default para ese provider y el CP tiene
  tarifa default
- **THEN** se usa la tarifa default del CP

#### Scenario: Ambos vacíos → PVP
- **WHEN** ni CC ni CP aportan tarifa default en modo discount
- **THEN** la rama equivale a PVP
