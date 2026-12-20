## Purpose

Asignación de N márgenes de beneficio del maestro Catalog a un
centro de coste por proveedor otorgante, con uno por defecto;
cascada de resolución margen CC → CustomerProvider → PVP; botón
Acciones del tab CC del Edit cliente según modalidad del CP.

## Requirements

### Requirement: Tabla worksite_provider_profit_margins
El sistema SHALL persistir asignaciones en
`worksite_provider_profit_margins` con `worksite_id`, `provider_id`
(Company otorgante), `profit_margin_id`, `is_default`, Auditable,
timestamps y soft delete. SHALL NOT copiar `margin_rate`. Unique
`(worksite_id, provider_id, profit_margin_id)` entre no eliminados.
Como máximo una fila `is_default` true por par worksite×provider
entre no eliminados.

#### Scenario: Pools distintos por proveedor
- **WHEN** el provider ACME asigna dos márgenes a un CC y el
  provider PROVEX asigna tres márgenes distintos al mismo CC
- **THEN** cada provider tiene su propio pool (y su default) sobre
  ese worksite

#### Scenario: Default único por par
- **WHEN** se marcan defaults en el pool de un provider sobre un CC
- **THEN** hay como máximo una fila `is_default` true para ese
  worksite×provider

#### Scenario: Duplicado rechazado
- **WHEN** se asigna de nuevo el mismo margen al mismo
  worksite×provider
- **THEN** la operación se rechaza

#### Scenario: % solo en maestro
- **WHEN** se consulta una asignación
- **THEN** el % proviene de `profit_margins.margin_rate`, no del
  pivote

### Requirement: Márgenes del provider otorgante Active
Los márgenes asignables SHALL pertenecer a la company del
`provider_id` otorgante y SHALL estar Active. El `provider_id` de
las mutaciones de sesión SHALL ser la company de sesión
(CurrentCompany). SHALL rechazar márgenes ajenos o Inactive.

#### Scenario: Margen de otra company
- **WHEN** se intenta asignar un `profit_margin_id` cuyo
  `company_id` no es el `provider_id` de la asignación
- **THEN** la operación se rechaza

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

### Requirement: Botón Acciones CC según modalidad del cliente
En el tab Centros de coste del Edit cliente, el botón de Acciones
que abre el modal de precios del CC SHALL depender de
`pricing_mode` del CustomerProvider: oculto si `none`; modal tarifas
si `discount`; modal márgenes si `margin`.

#### Scenario: Ninguno sin botón
- **WHEN** el modo del cliente es `none`
- **THEN** no se muestra el botón de precios del CC en Acciones

#### Scenario: Tarifa abre tarifas
- **WHEN** el modo del cliente es `discount`
- **THEN** el botón abre el modal de tarifas del CC

#### Scenario: Margen abre márgenes
- **WHEN** el modo del cliente es `margin`
- **THEN** el botón abre el modal de márgenes del CC

### Requirement: Cascada margen CC → CP → PVP
Al resolver la ficha en modalidad `margin` con Worksite opcional,
el sistema SHALL usar el `margin_rate` del margen default del pool
worksite×`provider_id` del CP si el pool no está vacío; si está
vacío, el margen default del CustomerProvider; si tampoco, PVP.
SHALL NOT implementar override de documento.

#### Scenario: CC con pool gana
- **WHEN** el modo es `margin`, hay CC con margen default para el
  provider del CP y también pool en el CP
- **THEN** el % efectivo viene del margen default del CC

#### Scenario: CC vacío cae a cliente
- **WHEN** el modo es `margin`, el CC no tiene default para ese
  provider y el CP tiene margen default
- **THEN** se usa el margen default del CP

#### Scenario: Ambos vacíos → PVP
- **WHEN** el modo es `margin` y ni CC ni CP aportan margen default
- **THEN** la rama equivale a PVP
