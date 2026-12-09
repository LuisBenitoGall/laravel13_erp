## Purpose

Direcciones (N) de un centro de coste (`WorksiteLocation`):
pertenencia al Worksite y a la company, principal único, y CRUD en el
tab Direcciones del Edit con ServerTable, modal y acciones masivas.

## Requirements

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

### Requirement: Principal único por Worksite
Como máximo una location `featured` (UI Principal) por Worksite entre
filas no eliminadas. Al marcar una como principal, el sistema SHALL
desmarcar la anterior de ese Worksite. Esa fila es la dirección por
defecto del CC (consumo en documentos = fuera de alcance).

#### Scenario: Marcar principal
- **WHEN** el actor marca una dirección como Principal y ya existía
  otra en el mismo Worksite
- **THEN** solo la marcada queda `featured=true`

#### Scenario: Primera dirección
- **WHEN** se crea la primera location de un Worksite
- **THEN** queda `featured=true` por defecto

### Requirement: Tab Direcciones con ServerTable y mass actions
El tab Direcciones del Edit Worksite SHALL listar las locations del
CC en `<ServerTable>` con columnas: dirección completa (calle, cp,
población, provincia, país), fecha de alta, principal, acciones; y
selección con acciones masivas activar, desactivar y eliminar. URIs
SHALL cumplir R-URL-01 bajo `/admin/companies/worksites/...`.

#### Scenario: Listado en tab
- **WHEN** un actor abre el tab Direcciones de un Worksite propio
- **THEN** ve el ServerTable de sus locations con las columnas
  acordadas

#### Scenario: Mass actions
- **WHEN** selecciona varias filas y elige activar, desactivar o
  eliminar
- **THEN** la operación aplica solo a esas locations del Worksite y
  company de sesión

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
