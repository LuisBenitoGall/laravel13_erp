## Purpose

Catálogo global de geografía Admin (Country → Province → Town): CRUD bajo
Configuración / Países al estilo v1, cascada JSON y seeder desde datos v1, sin
tenancy por company.

## Requirements

### Requirement: Catálogo global Country / Province / Town
El sistema SHALL persistir países, provincias y poblaciones (`Town`) como catálogo
global sin `company_id`, con soft delete y status Active/Inactive (columna string +
enum PHP). Province SHALL pertenecer a Country; Town SHALL pertenecer a Province.
Country SHALL incluir name, slug, code, alfa2, alfa3 y flag nullable.

#### Scenario: Sin tenancy
- **WHEN** se consulta el catálogo desde dos companies distintas
- **THEN** se ven los mismos registros globales

#### Scenario: Jerarquía
- **WHEN** se listan provincias de un país o poblaciones de una provincia
- **THEN** solo aparecen las hijas de ese padre (excluyendo soft-deleted por defecto)

### Requirement: CRUD Admin Configuración / Países (flujo v1)
El sistema SHALL exponer bajo Configuración → Países un Index ServerTable de países
con Acciones (toggle status, ir a provincias, Edit, Delete confirm) y alta/edición
adaptada a Inertia/React. Desde un país SHALL abrirse el Index de provincias; desde
una provincia, el Index de poblaciones (`Town`). Autorización vía Functionality
`countries` y permisos `countries.*` también para provincias y poblaciones. El
acceso al Index/dashboard SHALL exigir `countries.view` (no `countries.viewAny`).

#### Scenario: Usuario autorizado abre Países
- **WHEN** un usuario con `countries.view` (o Super Admin) abre Configuración →
  Países
- **THEN** ve el Index ServerTable de países

#### Scenario: Drill a provincias y poblaciones
- **WHEN** el usuario elige provincias en Acciones de un país y luego poblaciones en
  Acciones de una provincia
- **THEN** navega a los Indexes anidados correspondientes

#### Scenario: Sin permiso view
- **WHEN** un usuario sin `countries.view` y sin Super Admin fuerza la URL del
  Index de países
- **THEN** recibe 403

#### Scenario: Toggle status
- **WHEN** el usuario autorizado confirma el toggle de status en Acciones
- **THEN** el registro pasa entre Active e Inactive y el listado refleja el cambio

### Requirement: Indexes geográficos sin columna Estado
Los Indexes ServerTable de Países, Provincias y Poblaciones SHALL NOT mostrar
columna de estado textual cuando el status se gestiona con toggle en Acciones.
Los formularios Create/Edit MAY seguir incluyendo el campo status.

#### Scenario: Index Países sin Estado
- **WHEN** se carga el Index de Países
- **THEN** no hay columna Estado y el toggle de Acciones permanece

#### Scenario: Indexes Provincias y Poblaciones sin Estado
- **WHEN** se cargan los Indexes de Provincias o Poblaciones
- **THEN** tampoco muestran columna Estado

### Requirement: Iconos drill Map / MapPin distintos de Edit
En Acciones del Index de Países, la acción de provincias SHALL usar Lucide `Map`.
En Acciones del Index de Provincias, la acción de poblaciones SHALL usar Lucide
`MapPin`. Edit SHALL usar `Pencil` en ambos.

#### Scenario: País — Map vs Pencil
- **WHEN** se muestran Acciones de una fila de país
- **THEN** provincias usa Map y editar usa Pencil

#### Scenario: Provincia — MapPin vs Pencil
- **WHEN** se muestran Acciones de una fila de provincia
- **THEN** poblaciones usa MapPin y editar usa Pencil

### Requirement: Endpoints de cascada geográficos
El sistema SHALL exponer endpoints JSON autenticados para listar provincias de un
país y poblaciones de una provincia. La cascada SHALL devolver solo registros con
status Active y no soft-deleted (alineado a v1 filtrando activos).

#### Scenario: Provincias por país
- **WHEN** un usuario autenticado solicita la cascada de un Country existente
- **THEN** se devuelven sus provincias Active

#### Scenario: Poblaciones por provincia
- **WHEN** un usuario autenticado solicita la cascada de una Province existente
- **THEN** se devuelven sus towns Active

### Requirement: Seeder con datos v1
El sistema SHALL incluir un seeder que cargue países, provincias y poblaciones desde
los datos de v1, mapeando status 1→Active y 0→Inactive, preservando los IDs de v1.

#### Scenario: Seed en entorno limpio
- **WHEN** se ejecuta el seeder geográfico en base limpia
- **THEN** existen los registros portados desde v1 con los mismos IDs de origen

### Requirement: Default Active-first en Indexes geográficos
Los endpoints `table` de Countries, Provinces y Towns SHALL, cuando el cliente
no envía sorts, ordenar Active antes que Inactive y, como criterio secundario,
por `name`. SHALL NOT prefijar Active-first cuando el cliente envía sorts.

#### Scenario: Países sin sort del cliente
- **WHEN** se solicita el `table` de countries sin sorts
- **THEN** aparecen primero los Active y, dentro de cada grupo de status, por name

#### Scenario: Provincias y poblaciones sin sort
- **WHEN** se solicita el `table` de provinces o towns sin sorts
- **THEN** Active primero y luego name

#### Scenario: Geografía con sort del cliente
- **WHEN** el cliente envía un sort en countries, provinces o towns
- **THEN** se aplica ese sort sin prefijo Active-first obligatorio

### Requirement: Acciones masivas de status en Indexes geográficos
El sistema SHALL exponer en los Index ServerTable de Country, Province
y Town acciones masivas de activar y desactivar, autorizadas con
`countries.update` (Province y Town delegan en `countries.*`).

#### Scenario: Mass status países
- **WHEN** un actor autorizado selecciona varios países y elige
  activar o desactivar
- **THEN** todas las filas seleccionadas quedan con ese status

#### Scenario: Mass status provincias y poblaciones
- **WHEN** un actor autorizado hace lo mismo en Provincias o
  Poblaciones
- **THEN** el status se aplica a todas las seleccionadas de esa tabla

#### Scenario: Sin permiso update
- **WHEN** un actor sin `countries.update` intenta cambiar status en
  masa
- **THEN** la operación se rechaza

### Requirement: Acciones masivas de borrado todo o nada
El sistema SHALL exponer eliminación masiva en esos Indexes,
autorizada con `countries.delete`. Si alguna fila del conjunto está
bloqueada por las mismas reglas que el delete unitario, SHALL NOT
eliminarse ninguna y SHALL informarse el error.

#### Scenario: Mass delete todo o nada
- **WHEN** un actor autorizado intenta eliminar en masa un conjunto
  donde al menos una fila está bloqueada por las reglas unitarias
- **THEN** no se elimina ninguna fila del conjunto y se informa el
  error

#### Scenario: Mass delete permitido
- **WHEN** todas las filas seleccionadas son borrables según las
  reglas unitarias
- **THEN** todas se soft-deletean

#### Scenario: Sin permiso delete
- **WHEN** un actor sin `countries.delete` intenta eliminar en masa
- **THEN** la operación se rechaza
