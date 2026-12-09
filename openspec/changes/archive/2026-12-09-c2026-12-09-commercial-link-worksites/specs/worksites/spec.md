# Spec Delta — worksites

## ADDED Requirements

### Requirement: Worksites de Company tutelada o contraparte comercial
El sistema MAY persistir Worksites con `company_id` igual a una Company
tutelada (u otra contraparte comercial). El Index y CRUD bajo
`/admin/companies/worksites` de la sesión SHALL seguir acotados a
CurrentCompany. La gestión en nombre de una tutelada o lectura vía
vínculo comercial SHALL ocurrir por el tab
`commercial-link-worksites`.

#### Scenario: company_id = tutelada
- **WHEN** un actor autorizado crea un CC desde el tab CP de una
  contraparte tutelada
- **THEN** el Worksite queda con `company_id` = id de la tutelada

#### Scenario: Index sesión no lista tuteladas ajenas
- **WHEN** la tutora lista `/admin/companies/worksites` en su sesión
- **THEN** no ve por defecto los CC cuya `company_id` es la tutelada
  (siguen en el tab CP)

## MODIFIED Requirements

### Requirement: Sin CRUD nested bajo clientes
El sistema SHALL NOT exponer nested bajo la ficha de cliente/proveedor
como sustituto del maestro de sesión ni UI de overrides de tarifa en
obra. SHALL permitir el tab nested declarado en
`commercial-link-worksites` (listado + modal create/edit/status/delete
de Worksites de la Company contraparte, sin pricing).

#### Scenario: Rutas nested retiradas
- **WHEN** se revisan las rutas admin de companies
- **THEN** no quedan rutas nested de maestro/pricing-por-obra bajo
  cliente; sí pueden existir las rutas del tab
  `commercial-link-worksites`

#### Scenario: Rutas nested comerciales permitidas
- **WHEN** se revisan las rutas admin de companies
- **THEN** existen rutas nested
  `customers|{providers}/{cp}/worksites*` del tab comercial

#### Scenario: Sin overrides de tarifa en ficha CP
- **WHEN** un actor abre el tab Centros de coste del CP
- **THEN** no hay UI de rates/discount/margin de obra en ese tab

### Requirement: Aislamiento tenant
Las operaciones sobre Worksite SHALL respetar R-TEN-05 respecto a
`company_id`, **salvo** el circuito declarado en
`commercial-link-worksites` (ficha CP + authz create abierta en
tutelada / ciclo de vida tutora / dueño en cuenta propia; lectura
R-TEN-10 anclada al vínculo).

#### Scenario: Cross-tenant
- **WHEN** un actor intenta acceder a un Worksite de otra company
  fuera del circuito comercial autorizado
- **THEN** no obtiene la fila / la operación no aplica

#### Scenario: Lectura vía ficha CP
- **WHEN** un actor con permisos abre el table nested del tab CP
- **THEN** puede listar Worksites de la Company contraparte aunque no
  sea CurrentCompany
