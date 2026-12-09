# Spec Delta — worksite-locations

## MODIFIED Requirements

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
