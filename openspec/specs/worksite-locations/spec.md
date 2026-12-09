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
El tab Direcciones del Edit Worksite (y el drill-down comercial que
reutilice el mismo panel) SHALL listar las locations del CC en
`<ServerTable>` con columnas separadas: dirección, CP, población,
provincia y país (cada una con filtro de cabecera), más fecha de alta,
principal y acciones; y selección con acciones masivas activar,
desactivar y eliminar. SHALL NOT usar una única columna
`address_label` como presentación principal de esos datos geo. URIs
SHALL cumplir R-URL-01 bajo `/admin/companies/worksites/...` (y nested
CP según `commercial-link-worksite-locations`).

#### Scenario: Listado en tab
- **WHEN** un actor abre el tab Direcciones de un Worksite propio
- **THEN** ve el ServerTable de sus locations con las columnas
  acordadas (dirección, CP, población, provincia, país, fecha de alta,
  principal)

#### Scenario: Mass actions
- **WHEN** selecciona varias filas y elige activar, desactivar o
  eliminar
- **THEN** la operación aplica solo a esas locations del Worksite y
  company de sesión

#### Scenario: Cinco columnas filtrables
- **WHEN** un actor abre la tabla de direcciones de un CC
- **THEN** ve columnas Dirección, CP, Población, Provincia y País,
  cada una con filtro de cabecera

#### Scenario: Mismo layout en ficha CP
- **WHEN** un actor abre el drill-down de direcciones en el tab
  Centros de coste de Cliente o Proveedor
- **THEN** ve el mismo desglose de columnas y filtros

#### Scenario: Filtro por población
- **WHEN** filtra la columna población por un fragmento del nombre
- **THEN** el table JSON solo incluye locations cuya población
  coincide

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
