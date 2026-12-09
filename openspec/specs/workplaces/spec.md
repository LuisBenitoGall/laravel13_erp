## Purpose

Centros de trabajo (`Workplace`) de la company en sesión: CRUD con
ServerTable, dirección embebida (una por centro) y menú bajo Empresas.
Base operativa distinta de Obra (`Worksite`) y del Directorio de companies.
En grupo societario (opción A), las sedes operativas viven en la matriz.

## Requirements

### Requirement: Centros de trabajo del grupo viven en la matriz
En el modelo de grupo societario (opción A), los workplaces operativos SHALL
pertenecer a la Company matriz. El menú Centros de trabajo (sesión matriz)
SHALL ser el único CRUD de alta/edición de esas sedes, incluida la gestión del
vínculo N:N a Delegaciones.

#### Scenario: CRUD solo en Centros de trabajo
- **WHEN** un actor gestiona sedes del grupo
- **THEN** lo hace bajo `/admin/workplaces` (matriz), no creando workplaces
  con dueño = Delegación

### Requirement: Workplace de la company en sesión
El sistema SHALL persistir centros de trabajo (`Workplace`) con
`BelongsToCompany`. El Index y CRUD bajo `/admin/companies/workplaces`
SHALL acotarse a la company de sesión. SHALL NOT nombrar esta entidad
`Worksite` ni `Workspace` en código. La lectura/mutación de workplaces
de otra company SHALL fallar (404/403) **salvo** el circuito declarado
en `commercial-link-workplaces` (ficha CP + authz tutora/propia).

#### Scenario: Scope sesión
- **WHEN** un actor con company de sesión lista o crea workplaces en el
  Index global
- **THEN** solo opera sobre workplaces de esa company

#### Scenario: Aislamiento cruzado
- **WHEN** un actor intenta ver o mutar un workplace de otra company
  fuera del circuito comercial autorizado
- **THEN** la operación falla (404/403); no filtra datos ajenos

### Requirement: Sedes de Company tutelada o contraparte comercial
El sistema MAY persistir Workplaces con `company_id` igual a una Company
tutelada (u otra contraparte comercial). Esas sedes SHALL NOT confundirse
con sedes del grupo societario de la matriz: el CRUD de grupo sigue bajo
`/admin/companies/workplaces` de la sesión matriz. La gestión en nombre
de una tutelada SHALL ocurrir vía el tab comercial
(`commercial-link-workplaces`) por la tutora.

#### Scenario: company_id = tutelada
- **WHEN** la tutora crea una sede desde el tab CP de una contraparte
  tutelada
- **THEN** el Workplace queda con `company_id` = id de la tutelada

#### Scenario: Index sesión no lista tuteladas ajenas
- **WHEN** la tutora lista `/admin/companies/workplaces` en su sesión
- **THEN** no ve por defecto las sedes cuya `company_id` es la tutelada
  (siguen en el tab CP)

### Requirement: CRUD Workplace con ServerTable
El sistema SHALL exponer CRUD completo de Workplace bajo
`/admin/workplaces`: Index con `<ServerTable>`, Create, Edit y Delete
(soft), con Policy y permisos Spatie `workplaces.*`. El Edit (y Create si
aplica) de un workplace de la matriz SHALL permitir gestionar el mapeo N:M a
Delegaciones hijas y la delegación preferida, sin alterar el resto del MVP.

#### Scenario: Index Tabulator
- **WHEN** el actor con `workplaces.view` abre el Index
- **THEN** ve un listado `<ServerTable>` de workplaces de la sesión

#### Scenario: Create Edit Delete
- **WHEN** el actor autorizado crea, edita o elimina un workplace
- **THEN** la mutación aplica solo al registro de su company de sesión

#### Scenario: Gestión de vínculos en ficha sede
- **WHEN** el actor autorizado edita un workplace de la matriz
- **THEN** puede añadir/quitar delegaciones vinculadas y la preferida

### Requirement: Index con columnas geo separadas
El Index ServerTable de workplaces de sesión SHALL mostrar columnas
Dirección, CP, Población, Provincia y País, cada una con filtro
like/string de cabecera. SHALL mantener nombre, principal y estado.
Label de código postal = CP (abreviado).

#### Scenario: Cinco columnas filtrables en Index sesión
- **WHEN** un actor abre `/admin/companies/workplaces`
- **THEN** ve Dirección, CP, Población, Provincia y País con filtro
  cada una

#### Scenario: Filtro por población
- **WHEN** filtra la columna población por un fragmento del nombre
- **THEN** el table JSON solo incluye workplaces cuya población
  coincide

### Requirement: Dirección embebida MVP
Cada Workplace SHALL tener como máximo una dirección embebida
(`address`, `cp`, `town_id`). El formulario SHALL ofrecer cascada
país → provincia → población del catálogo geográfico y persistir
`town_id` (no country/province en tabla). Campos MVP: name, dirección,
`featured` y status. SHALL NOT exponer logo, website, email, phone,
description, nif ni zone.

#### Scenario: Formulario MVP
- **WHEN** el actor crea o edita un workplace
- **THEN** puede informar name, address, cp, town (vía cascada),
  Principal (`featured`) y status; no ve campos v1 fuera del MVP

### Requirement: Principal (`featured`) único por company
El sistema SHALL permitir como máximo un workplace `featured` (UI:
**Principal**) por company. Al marcar uno como principal, SHALL
desmarcar el anterior de esa company. El primer workplace creado de una
company SHALL quedar featured por defecto. El centro principal SHALL
representar la dirección operativa por defecto (facturación, pedidos y
usos futuros); el consumo en documentos queda fuera de este change.

#### Scenario: Marcar principal
- **WHEN** el actor marca un workplace como Principal y ya existía otro
- **THEN** solo el marcado queda featured=true

#### Scenario: Primer centro
- **WHEN** se crea el primer workplace de la company
- **THEN** queda featured=true

#### Scenario: Default switch Principal en Create
- **WHEN** el actor abre Create y no hay workplaces Active
- **THEN** el Switch Principal inicia en true
- **WHEN** el actor abre Create y ya existe ≥1 workplace Active
- **THEN** el Switch Principal inicia en false

### Requirement: Layout Create/Edit Workplace
El formulario Create/Edit SHALL, en viewports grandes, colocar Dirección
(~75%) y Código postal (~25%) en la misma fila, y Estado (~25%) junto al
Switch Principal. SHALL NOT usar el label «Destacado»; la UI usa
«Principal».

#### Scenario: Fila dirección y estado
- **WHEN** el actor abre Create o Edit de un centro de trabajo en
  viewport grande
- **THEN** ve Dirección+CP en una fila y Estado+Principal en otra

#### Scenario: Acciones form y Volver
- **WHEN** el actor está en Create o Edit
- **THEN** Guardar/Cancelar están alineados a la derecha (`FormActions`)
  y Volver lleva a `/admin/workplaces`

### Requirement: Menú y Functionality workplaces
El sistema SHALL registrar Functionality `workplaces` bajo Module
`empresas` y exponer el ítem de menú Centros de trabajo hacia
`/admin/workplaces`, con `.view` usable junto a `empresas.access` en
roles básicos.

#### Scenario: Entrada de menú
- **WHEN** un usuario con `empresas.access` y `workplaces.view` obtiene
  el menú
- **THEN** ve Centros de trabajo bajo Empresas y puede abrir el Index
