# Spec Delta — worksite-locations

## ADDED Requirements

### Requirement: Circuito comercial nested de locations
Además del Edit sesión, el sistema SHALL permitir listar y mutar
locations vía nested bajo ficha Cliente/Proveedor según
`commercial-link-worksite-locations`, con assert de que el Worksite
pertenece a la Company contraparte.

#### Scenario: Nested bajo CP
- **WHEN** un actor autorizado opera
  `customers|{providers}/{cp}/worksites/{worksite}/locations*`
- **THEN** las operaciones aplican solo a locations de ese Worksite de
  la contraparte

## MODIFIED Requirements

### Requirement: Direcciones N de un Worksite
El sistema SHALL persistir direcciones en `worksite_locations` con
`worksite_id`, `company_id` denormalizado del Worksite padre,
`address`, `cp`, `town_id`, `featured`, `status`, auditoría y soft
delete.

#### Scenario: Alta bajo un CC
- **WHEN** un actor autorizado crea una dirección desde el Edit de un
  Worksite de su company o desde el drill-down comercial autorizado
- **THEN** la fila queda con ese `worksite_id` y el `company_id` del
  Worksite padre

#### Scenario: Aislamiento tenant
- **WHEN** un actor intenta operar sobre una location de otra company
  fuera del circuito comercial autorizado
- **THEN** la operación no aplica (R-TEN-05); el circuito CP se rige
  por `commercial-link-worksite-locations` (R-TEN-10)

### Requirement: Modal create/edit de location
El sistema SHALL permitir crear y editar una location en el mismo
modal, con dirección, CP, cascada geográfica a `town_id`, Principal y
estado. Autorización vía permisos `worksites.*` del padre (sin
Functionality propia), incluido el drill-down comercial con authz
create vs lifecycle de `commercial-link-worksite-locations`.

#### Scenario: Añadir desde barra
- **WHEN** el actor pulsa Añadir dirección en el Edit del CC o en el
  drill-down comercial con permiso de create
- **THEN** se abre el modal de alta de location

#### Scenario: Editar desde fila
- **WHEN** el actor edita una location desde las acciones de fila
- **THEN** se abre el mismo modal con los datos de esa fila

#### Scenario: Sin permiso
- **WHEN** un actor sin el permiso worksites requerido para la acción
  (o fuera del perímetro comercial) intenta mutar locations
- **THEN** la operación se rechaza
