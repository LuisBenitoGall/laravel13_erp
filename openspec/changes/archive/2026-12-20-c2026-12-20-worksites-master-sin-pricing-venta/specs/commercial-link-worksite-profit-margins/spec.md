# Spec Delta — commercial-link-worksite-profit-margins

## ADDED Requirements

### Requirement: Mutación del pool márgenes CC solo vía vínculo cliente
Asignar, marcar default, quitar o listar (JSON) márgenes de un
worksite×provider SHALL autorizarse por el circuito commercial-link
(sesión = proveedor; CC de la contraparte; manage de worksites del
vínculo). SHALL NOT autorizarse solo por ser dueño del CC de la
sesión.

#### Scenario: CC propio no muta pool de márgenes
- **WHEN** un actor con `worksites.update` intenta mutar o listar el
  pool de márgenes sobre un CC de su propia company
- **THEN** la operación se rechaza

#### Scenario: Cliente sigue gestionando márgenes de CC contraparte
- **WHEN** el proveedor con manage commercial-link y modo `margin`
  abre Acciones de un CC en Edit cliente
- **THEN** puede gestionar el pool de márgenes de ese CC×provider

## MODIFIED Requirements

### Requirement: Modal de márgenes desde Acciones CC
Cuando `pricing_mode` del CP es `margin`, el tab CC del Edit
cliente SHALL exponer un rowAction que abre un modal de márgenes
del Worksite para el provider de sesión (Select + listado con
default y desvincular+ConfirmDialog). URIs
`/admin/companies/worksites/{worksite}/profit-margins*`
(R-URL-01). Authz = commercial-link manage del vínculo (no dueño
del CC de sesión).

#### Scenario: Acción Márgenes abre modal
- **WHEN** el modo del cliente es `margin` y el actor usa la acción
  de precios en una fila de CC
- **THEN** se abre el modal de márgenes de ese worksite

#### Scenario: Listado en modal
- **WHEN** el modal está abierto con varios márgenes asignados
- **THEN** se ve tabla con nombre, indicador en la default, Marcar
  por defecto en el resto, y desvincular+confirm en todas

#### Scenario: Asignar desde modal
- **WHEN** el actor elige un margen en el Select y asigna
- **THEN** queda en el pool de ese CC×provider de sesión y aparece
  en la tabla del modal

### Requirement: Pool márgenes CC solo desde circuito cliente
Este capability SHALL NOT añadir gestión del pool de márgenes
CC×provider en Edit maestro Worksite. Mutaciones SHALL fijar
`provider_id` = CurrentCompany (R-TEN-05). Authz de esas
mutaciones = commercial-link, no dueño del CC de sesión.

#### Scenario: Sin pestaña en Edit Worksite
- **WHEN** un actor abre Edit maestro de un centro de coste
- **THEN** no gestiona el pool de márgenes CC en esa ficha (este
  change)

#### Scenario: Tenant
- **WHEN** se muta el pool
- **THEN** `provider_id` es la company de sesión y no se mutan pools
  de otro provider (R-TEN-05)
