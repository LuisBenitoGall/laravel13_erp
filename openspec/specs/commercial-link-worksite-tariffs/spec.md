## Purpose

Asignación de N tarifas de venta del maestro Catalog a un centro de
coste por proveedor otorgante, con una por defecto, y cascada de
resolución CC → CustomerProvider → PVP (sin override de pedido).

## Requirements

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

### Requirement: Tarifas CC fuera del drill-down Direcciones
En el tab Centros de coste del Edit cliente, el drill-down de
Direcciones SHALL NOT mostrar ni mezclar la gestión de tarifas del
pool CC×provider.

#### Scenario: Direcciones sin tarifas
- **WHEN** el actor abre Direcciones de un CC
- **THEN** solo ve el flujo de direcciones (sin panel de tarifas)

### Requirement: Modal de tarifas desde la lista de CC
En la lista de centros de coste del Edit cliente, cuando
`pricing_mode` del CustomerProvider es `discount`, el sistema SHALL
exponer un rowAction (icono) que abre un modal de tarifas de ese
Worksite para el provider de sesión. El modal SHALL permitir asignar
vía Select y listar asignaciones en tabla sencilla (no Tabulator):
nombre; indicador Por defecto en la default; botón Marcar por
defecto en las demás; desvincular con icono eliminar + ConfirmDialog
en todas. Si el modo no es `discount`, SHALL NOT mostrar esa acción
de tarifas (ver gating de modalidad en
`commercial-link-worksite-profit-margins`).

#### Scenario: Acción Tarifas abre modal
- **WHEN** el modo del cliente es `discount` y el actor usa la
  acción Tarifas en una fila de CC
- **THEN** se abre el modal de tarifas de ese worksite

#### Scenario: Listado en modal
- **WHEN** el modal está abierto con varias tarifas asignadas
- **THEN** se ve tabla con nombre, indicador en la default, Marcar
  por defecto en el resto, y desvincular+confirm en todas

#### Scenario: Asignar desde modal
- **WHEN** el actor elige una tarifa en el Select y asigna
- **THEN** queda en el pool de ese CC×provider de sesión y aparece
  en la tabla del modal

### Requirement: Mutación del pool CC solo vía vínculo cliente
Asignar, marcar default, quitar o listar (JSON) tarifas de un
worksite×provider SHALL autorizarse por el circuito commercial-link
(sesión = proveedor; CC de la contraparte; manage de worksites del
vínculo). SHALL NOT autorizarse solo por ser dueño del CC de la
sesión.

#### Scenario: CC propio no muta pool de venta
- **WHEN** un actor con `worksites.update` intenta mutar o listar el
  pool de tarifas sobre un CC de su propia company
- **THEN** la operación se rechaza

#### Scenario: Cliente sigue gestionando CC de contraparte
- **WHEN** el proveedor con manage commercial-link abre Acciones de
  un CC en Edit cliente (modo tarifa)
- **THEN** puede gestionar el pool de ese CC×provider en el modal

### Requirement: UI de gestión del pool CC×provider
El sistema SHALL exponer listado/alta/cambio de default/baja del pool
para el provider de sesión sobre un Worksite autorizado, bajo URIs
R-URL-01 anidadas al worksite. En el circuito cliente SHALL
gestionarse vía modal desde la lista de CC **cuando el modo del CP
es `discount`** (no desde el drill-down de Direcciones). El Edit
maestro Worksite de sesión SHALL NOT ofrecer panel ni tab de ese
pool. Authz = commercial-link manage (no dueño del CC de sesión).

#### Scenario: Edit Worksite sesión
- **WHEN** un actor con permiso gestiona un CC de su perímetro en
  Edit Worksite
- **THEN** no asigna, no marca default y no quita tarifas de venta
  desde esa ficha

#### Scenario: Tenant
- **WHEN** se muta el pool
- **THEN** `provider_id` es la company de sesión y no se mutan pools
  de otro provider (R-TEN-05)

#### Scenario: Circuito cliente vía modal
- **WHEN** un actor con manage en Edit cliente en modo `discount`
  abre Tarifas desde la fila de un CC
- **THEN** gestiona el pool en el modal (sin pasar por Direcciones)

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
