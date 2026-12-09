## Purpose

Tab Centros de trabajo en la ficha comercial Cliente/Proveedor: listar y
(según perímetro) gestionar sedes de la Company contraparte.

## Requirements

### Requirement: Tab Centros de trabajo en Edit Cliente y Proveedor
El sistema SHALL exponer un tab de Centros de trabajo en el Edit de
Cliente y de Proveedor, siempre visible, con ServerTable de Workplaces
cuya `company_id` es la Company contraparte del vínculo. La lectura
SHALL exigir permiso del circuito comercial (`.view` del recurso) y
`workplaces.view`. URIs nested SHALL cumplir R-URL-01 bajo `/admin`.

#### Scenario: Misma lista en ambos circuitos
- **WHEN** la misma Company es contraparte en un vínculo cliente y en
  uno proveedor
- **THEN** ambos Edit muestran el mismo conjunto de sedes de esa Company

#### Scenario: Tab visible sin tutela
- **WHEN** la contraparte tiene cuenta propia (no tutelada)
- **THEN** el tab sigue visible y lista sus sedes (si las hay)

#### Scenario: 403 sin workplaces.view
- **WHEN** el actor tiene acceso al Edit del CP pero no `workplaces.view`
- **THEN** el table nested responde 403

### Requirement: Mutación solo tutora o propia Company
Crear (modal), editar, activar/desactivar y eliminar sedes desde este tab
SHALL estar permitido solo si (a) la contraparte está tutelada por la
sesión, o (b) la sesión es la propia contraparte. SHALL exigir
`customers.update` o `providers.update` según circuito y el permiso
`workplaces` de la acción (`create`/`update`/`delete`). El formulario
modal SHALL usar los mismos campos MVP que Create de workplaces de
sesión (sin mapa a Delegaciones).

#### Scenario: Tutor gestiona tutelada
- **WHEN** la sesión es tutora y la contraparte está tutelada
- **THEN** puede alta/edición/toggle/borrado desde el tab

#### Scenario: Tercero no gestiona cuenta propia
- **WHEN** la sesión no es la contraparte y la contraparte no está
  tutelada por la sesión
- **THEN** las mutaciones responden 403 y no hay CTA/acciones de gestión

#### Scenario: Modal mismo formulario
- **WHEN** el tutor (o la propia company) crea o edita una sede
- **THEN** el modal incluye nombre, dirección, CP, geo, estado y
  Principal

### Requirement: Tab sedes con columnas geo separadas
El ServerTable del tab Centros de trabajo en Edit Cliente/Proveedor
SHALL mostrar las mismas columnas geo que el Index de sesión:
Dirección, CP, Población, Provincia y País, cada una con filtro
like/string. SHALL mantener nombre, principal y estado.

#### Scenario: Mismo layout en ficha CP
- **WHEN** un actor abre el tab Centros de trabajo en Edit Cliente o
  Proveedor
- **THEN** ve el mismo desglose de columnas geo y filtros que el Index
  de workplaces de sesión
